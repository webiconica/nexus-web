<?php

namespace App\Services;

use App\Exceptions\AiInsufficientBalanceException;
use App\Models\AiUsageLog;
use App\Models\Setting;
use App\Models\Tenant;
use Exception;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class GeminiService
{
    public function __construct(
        protected AiWalletService $wallet
    ) {}

    public static function availableModels(): array
    {
        return [
            'gemini-3.8-flash' => [
                'label'         => 'Gemini 3.8 Flash (Recomendado - Rápido y Económico)',
                'input_per_1m'  => 0.15,
                'output_per_1m' => 0.60,
            ],
            'gemini-3.5-flash-lite' => [
                'label'         => 'Gemini 3.5 Flash-Lite (Ultra Económico - Ideal Chatbot)',
                'input_per_1m'  => 0.075,
                'output_per_1m' => 0.30,
            ],
            'gemini-3.1-pro-preview' => [
                'label'         => 'Gemini 3.1 Pro (Máxima Calidad y Razonamiento)',
                'input_per_1m'  => 1.25,
                'output_per_1m' => 10.00,
            ],
        ];
    }

    protected function resolveCredentials(): array
    {
        $tenant = TenantContext::current();
        $allowByok = $tenant ? (bool) ($tenant->ai_allow_byok ?? true) : true;
        $dbKey = trim((string) Setting::where('key', 'gemini_api_key')->value('value'));

        if ($allowByok && $dbKey !== '') {
            return [
                'key'    => $dbKey,
                'source' => 'byok',
                'tenant' => $tenant,
            ];
        }

        return [
            'key'    => trim((string) config('services.gemini.key', '')),
            'source' => 'platform',
            'tenant' => $tenant,
        ];
    }

    protected function getExchangeRate(): float
    {
        $rate = Setting::where('key', 'ai_usd_to_mxn')->value('value');
        if (is_numeric($rate) && (float) $rate > 0) {
            return (float) $rate;
        }

        return (float) config('services.gemini.usd_to_mxn', 20.00);
    }

    protected function getMarkupMultiplier(string $source): float
    {
        // Con llave propia (BYOK) mostramos costo puro; con llave de plataforma aplicamos margen operativo
        if ($source === 'byok') {
            return 1.0;
        }

        $mult = (float) config('services.gemini.markup_multiplier', 3.0);
        return $mult >= 1.0 ? $mult : 1.0;
    }

    public function isEnabled(): bool
    {
        $enabled = Setting::where('key', 'ai_enabled')->value('value');
        $creds = $this->resolveCredentials();
        $isFlagActive = $enabled === null || $enabled === '' || $enabled === '1';

        return $isFlagActive && !empty($creds['key']);
    }

    /**
     * @throws AiInsufficientBalanceException
     */
    protected function assertHasBalance(?Tenant $tenant, string $source, float $minRequiredMxn = 0.0001): void
    {
        if ($source === 'byok' || !$tenant || $tenant->ai_unlimited) {
            return;
        }

        if (!$this->wallet->hasAvailableBalance($tenant, $minRequiredMxn)) {
            $msg = $minRequiredMxn > 0.01
                ? 'Tu saldo de IA es insuficiente para generar imágenes (requiere al menos $' . number_format($minRequiredMxn, 2) . ' MXN). Recarga una bolsa en Panel → Saldo IA.'
                : 'Tu saldo de IA llegó a $0.00 MXN. Recarga una bolsa de tokens en Panel → Saldo IA para reactivar el asistente (tu sitio web y CRM siguen operando con normalidad).';

            throw new AiInsufficientBalanceException($msg);
        }
    }

    /**
     * Genera una portada con Imagen 4 / Gemini Flash Image, la convierte a .webp
     * y descuenta el costo real + margen operativo de la billetera del tenant.
     *
     * @throws AiInsufficientBalanceException
     */
    public function generateImage(string $imagePrompt, string $topic, string $module = 'images', string $aspectRatio = '16:9'): string
    {
        $creds = $this->resolveCredentials();

        if (empty($creds['key'])) {
            throw new Exception('Falta la API Key de Gemini para generar la imagen.');
        }

        $rate       = $this->getExchangeRate();
        $multiplier = $this->getMarkupMultiplier($creds['source']);

        // Validar antes de llamar a Google que tenga al menos el costo mínimo de imagen (modelo más económico: $0.02 USD)
        $minRequiredMxn = round(0.02 * $rate * $multiplier, 4);
        $this->assertHasBalance($creds['tenant'], $creds['source'], $minRequiredMxn);

        $apiKey      = $creds['key'];
        $base64Image = null;
        $mimeType    = 'image/png';
        $usedModel   = null;
        $costUsd     = 0.04;
        $errors      = [];

        $aspectRatio = in_array($aspectRatio, ['1:1', '16:9', '9:16', '4:3', '3:4'], true) ? $aspectRatio : '16:9';

        // 1. Intentar primero con modelos Imagen 4 (:predict)
        $imagenModels = [
            'imagen-4.0-generate-001'      => 0.04,
            'imagen-4.0-fast-generate-001' => 0.02,
        ];

        foreach ($imagenModels as $modelName => $cost) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:predict?key={$apiKey}";

            $response = Http::timeout(60)->post($url, [
                'instances' => [
                    ['prompt' => $imagePrompt],
                ],
                'parameters' => [
                    'sampleCount' => 1,
                    'aspectRatio' => $aspectRatio,
                ],
            ]);

            if ($response->successful()) {
                $b64 = $response->json('predictions.0.bytesBase64Encoded');
                if (!empty($b64)) {
                    $base64Image = $b64;
                    $mimeType    = $response->json('predictions.0.mimeType') ?? 'image/png';
                    $usedModel   = $modelName;
                    $costUsd     = $cost;
                    break;
                }
            }

            $errMsg   = $response->json('error.message') ?? ('HTTP ' . $response->status());
            $errors[] = "{$modelName}: {$errMsg}";
        }

        // 2. Respaldo con generación nativa de imágenes en Gemini (:generateContent)
        if (empty($base64Image)) {
            $fallbackModels = [
                'gemini-2.5-flash-image' => 0.039,
            ];

            foreach ($fallbackModels as $modelName => $cost) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}";

                $fallbackPrompt = $aspectRatio === '1:1'
                    ? "Generate a high-quality 1:1 square minimal brand icon/emblem centered on a clean background with no embedded text: {$imagePrompt}"
                    : "Generate a high-quality {$aspectRatio} landscape editorial cover image with no embedded text: {$imagePrompt}";

                $response = Http::timeout(60)->post($url, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $fallbackPrompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'responseModalities' => ['IMAGE', 'TEXT'],
                    ],
                ]);

                if ($response->successful()) {
                    $parts = $response->json('candidates.0.content.parts', []);
                    foreach ($parts as $part) {
                        $inline = $part['inlineData'] ?? $part['inline_data'] ?? null;
                        if (!empty($inline['data'])) {
                            $base64Image = $inline['data'];
                            $mimeType    = $inline['mimeType'] ?? $inline['mime_type'] ?? 'image/png';
                            $usedModel   = $modelName;
                            $costUsd     = $cost;
                            break 2;
                        }
                    }
                }

                $errMsg   = $response->json('error.message') ?? ('HTTP ' . $response->status());
                $errors[] = "{$modelName}: {$errMsg}";
            }
        }

        if (empty($base64Image)) {
            throw new Exception('No se pudo generar la imagen con IA. Detalle de Google: ' . implode(' | ', $errors));
        }

        $binaryData = base64_decode($base64Image);
        if ($binaryData === false || $binaryData === '') {
            throw new Exception('La API devolvió datos de imagen corruptos o vacíos.');
        }

        $slug   = Str::slug(Str::limit($topic, 40, '')) ?: 'portada';
        $random = Str::random(6);

        // Convertir a .webp con Intervention Image v4; respaldo a formato original si GD no soporta WebP
        try {
            $manager     = ImageManager::usingDriver(Driver::class);
            $image       = $manager->decode($binaryData);
            $encodedWebp = $image->encodeUsingFormat(Format::WEBP, quality: 82);
            $filename    = "media/{$slug}-ai-{$random}.webp";
            Storage::disk('public')->put($filename, (string) $encodedWebp);
        } catch (Exception $imgEx) {
            $ext      = (str_contains((string) $mimeType, 'jpeg') || str_contains((string) $mimeType, 'jpg')) ? 'jpg' : 'png';
            $filename = "media/{$slug}-ai-{$random}.{$ext}";
            Storage::disk('public')->put($filename, $binaryData);
        }

        $billedMxn = round($costUsd * $rate * $multiplier, 4);

        AiUsageLog::create([
            'module'            => $module . '_image',
            'model'             => $usedModel ?? 'imagen-4.0-generate-001',
            'key_source'        => $creds['source'],
            'prompt_tokens'     => 0,
            'completion_tokens' => 0,
            'total_tokens'      => 0,
            'cost_usd'          => $costUsd,
            'cost_mxn'          => $billedMxn,
        ]);

        if ($creds['source'] === 'platform' && $creds['tenant']) {
            $this->wallet->debitUsage(
                $creds['tenant'],
                $billedMxn,
                0,
                'images',
                $usedModel ?? 'imagen-4.0-generate-001',
                "Generación de imagen IA ({$module})"
            );
        }

        return asset('storage/' . $filename);
    }

    public function testConnection(?string $customKey = null): array
    {
        $customKey = trim((string) $customKey);

        if ($customKey !== '') {
            $keyToTest = $customKey;
            $label = 'tu API Key personalizada';
        } else {
            $creds = $this->resolveCredentials();
            $keyToTest = $creds['key'];
            $label = $creds['source'] === 'byok'
                ? 'la API Key guardada en este sitio'
                : 'el motor de IA incluido de la plataforma';
        }

        if ($keyToTest === '') {
            return [
                'ok'      => false,
                'message' => 'No hay ninguna API Key configurada ni en el sitio ni en el servidor.',
            ];
        }

        $response = Http::timeout(15)
            ->get("https://generativelanguage.googleapis.com/v1beta/models?key={$keyToTest}");

        if ($response->successful()) {
            return [
                'ok'      => true,
                'message' => "Conexión exitosa con Google Gemini usando {$label}.",
            ];
        }

        $errorMsg = $response->json('error.message') ?? 'Error desconocido al conectar con Google.';
        return [
            'ok'      => false,
            'message' => 'Error de API: ' . $errorMsg,
        ];
    }

    /**
     * Genera texto, JSON estructurado o análisis multimodal ($extraParts para PDF/imágenes)
     * descontando en automático de la billetera del tenant.
     */
    public function generate(
        string $prompt,
        string $module = 'general',
        ?string $model = null,
        ?array $responseSchema = null,
        float $temperature = 0.7,
        array $extraParts = []
    ): array {
        $creds = $this->resolveCredentials();

        if (empty($creds['key'])) {
            throw new Exception('No hay una API Key de Gemini configurada en el servidor ni en este sitio.');
        }

        $this->assertHasBalance($creds['tenant'], $creds['source']);

        $selectedModel = $model
            ?: Setting::where('key', 'ai_default_model')->value('value')
            ?: 'gemini-3.8-flash';

        $legacyMap = [
            'gemini-2.5-flash'      => 'gemini-3.8-flash',
            'gemini-2.5-flash-lite' => 'gemini-3.5-flash-lite',
            'gemini-2.5-pro'        => 'gemini-3.1-pro-preview',
        ];
        if (isset($legacyMap[$selectedModel])) {
            $selectedModel = $legacyMap[$selectedModel];
        }

        $generationConfig = [
            'temperature'     => $temperature,
            'maxOutputTokens' => 16384,
        ];

        if ($responseSchema !== null) {
            $generationConfig['responseMimeType'] = 'application/json';
            $generationConfig['responseSchema'] = $responseSchema;
        }

        $parts = array_merge($extraParts, [['text' => $prompt]]);
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$selectedModel}:generateContent?key={$creds['key']}";

        $response = Http::timeout(90)->post($url, [
            'contents'         => [['parts' => $parts]],
            'generationConfig' => $generationConfig,
        ]);

        if ($response->failed()) {
            $error = $response->json('error.message') ?? $response->body();
            throw new Exception("Error Gemini ({$selectedModel}): {$error}");
        }

        $json = $response->json();
        $rawText = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';

        $usage            = $json['usageMetadata'] ?? [];
        $promptTokens     = (int) ($usage['promptTokenCount'] ?? 0);
        $completionTokens = (int) ($usage['candidatesTokenCount'] ?? 0);
        $totalTokens      = (int) ($usage['totalTokenCount'] ?? ($promptTokens + $completionTokens));

        $costUsd   = $this->calculateCostUsd($selectedModel, $promptTokens, $completionTokens);
        $billedMxn = round($costUsd * $this->getExchangeRate() * $this->getMarkupMultiplier($creds['source']), 4);

        AiUsageLog::create([
            'module'            => $module,
            'model'             => $selectedModel,
            'key_source'        => $creds['source'],
            'prompt_tokens'     => $promptTokens,
            'completion_tokens' => $completionTokens,
            'total_tokens'      => $totalTokens,
            'cost_usd'          => $costUsd,
            'cost_mxn'          => $billedMxn,
        ]);

        if ($creds['source'] === 'platform' && $creds['tenant']) {
            $this->wallet->debitUsage(
                $creds['tenant'],
                $billedMxn,
                $totalTokens,
                $module,
                $selectedModel
            );
        }

        if ($responseSchema !== null) {
            $decoded = json_decode($rawText, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('La IA devolvió un JSON inválido.');
            }
            return $decoded;
        }

        return ['text' => $rawText];
    }

    protected function calculateCostUsd(string $model, int $promptTokens, int $completionTokens): float
    {
        $catalog = self::availableModels();
        $rates = $catalog[$model] ?? ['input_per_1m' => 0.15, 'output_per_1m' => 0.60];

        $inputCost = ($promptTokens / 1_000_000) * $rates['input_per_1m'];
        $outputCost = ($completionTokens / 1_000_000) * $rates['output_per_1m'];

        return round($inputCost + $outputCost, 6);
    }

    /**
     * Resumen financiero compatible con /admin/settings y enriquecido para /admin/ia-saldo.
     */
    public static function getUsageSummary(): array
    {
        $tenant = TenantContext::current();
        $hasOwnKey = trim((string) Setting::where('key', 'gemini_api_key')->value('value')) !== '';
        $allowByok = $tenant ? (bool) ($tenant->ai_allow_byok ?? true) : true;
        $usingByok = $allowByok && $hasOwnKey;

        $baseQuery = AiUsageLog::where('key_source', $usingByok ? 'byok' : 'platform');
        $spentMxn      = (float) (clone $baseQuery)->sum('cost_mxn');
        $spentUsd      = (float) (clone $baseQuery)->sum('cost_usd');
        $totalRequests = (clone $baseQuery)->count();
        $totalTokens   = (int) (clone $baseQuery)->sum('total_tokens');

        if ($usingByok) {
            $isUnlimited = false;
            $includedMxn = 0.0;
            $topupMxn    = 0.0;
            $budgetMxn   = (float) (Setting::where('key', 'ai_budget_mxn')->value('value') ?? 100.00);
            $remainingMxn = max(0, $budgetMxn - $spentMxn);
            $percentUsed  = $budgetMxn > 0 ? min(100, round(($spentMxn / $budgetMxn) * 100, 1)) : 0;
        } else {
            $isUnlimited  = (bool) ($tenant?->ai_unlimited ?? false);
            $includedMxn  = (float) ($tenant?->ai_included_balance_mxn ?? 0);
            $topupMxn     = (float) ($tenant?->ai_topup_balance_mxn ?? 0);
            $remainingMxn = $isUnlimited ? 0.0 : round($includedMxn + $topupMxn, 2);
            $budgetMxn    = round($remainingMxn + $spentMxn, 2);
            $percentUsed  = (!$isUnlimited && $budgetMxn > 0)
                ? min(100, round(($spentMxn / $budgetMxn) * 100, 1))
                : 0;
        }

        return [
            'budget_mxn'           => round($budgetMxn, 2),
            'spent_mxn'            => round($spentMxn, 2),
            'spent_usd'            => round($spentUsd, 4),
            'remaining_mxn'        => round($remainingMxn, 2),
            'included_balance_mxn' => round($includedMxn, 2),
            'topup_balance_mxn'    => round($topupMxn, 2),
            'total_balance_mxn'    => round($includedMxn + $topupMxn, 2),
            'percent_used'         => $percentUsed,
            'low_balance'          => !$isUnlimited && !$usingByok && $remainingMxn <= 10.00,
            'total_requests'       => $totalRequests,
            'total_tokens'         => $totalTokens,
            'key_source'           => $usingByok ? 'byok' : 'platform',
            'is_unlimited'         => $isUnlimited,
            'has_own_key'          => $hasOwnKey,
            'allow_byok'           => $allowByok,
        ];
    }
}