<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class HelpChatController extends Controller
{
    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message'        => 'required|string|max:500',
            'current_path'   => 'nullable|string|max:200',
            'history'        => 'nullable|array|max:8',
            'history.*.role' => 'required_with:history|in:user,bot',
            'history.*.text' => 'required_with:history|string|max:700',
        ]);

        $apiKey = trim((string) config('services.gemini.key', ''));
        if ($apiKey === '') {
            return response()->json([
                'status'              => 'success',
                'reply'               => 'El asistente de ayuda del panel no está configurado en el servidor en este momento. Puedes escribirnos directamente por WhatsApp para recibir soporte.',
                'links'               => [],
                'needs_human_support' => true,
            ]);
        }

        $tenant = TenantContext::current();
        $crmOnly = (bool) ($tenant?->crm_only_mode ?? false);
        $currentPath = '/' . ltrim((string) ($validated['current_path'] ?? '/dashboard'), '/');

        $manual = $this->loadManual();
        $availableRoutes = $this->resolveAvailableAdminRoutes($crmOnly);

        $routesCatalogText = collect($availableRoutes)
            ->map(fn (array $item) => "- {$item['label']}: {$item['url']}")
            ->implode("\n");

        $planNotice = $crmOnly
            ? "RESTRICCIÓN DEL PLAN ACTUAL: Esta cuenta opera en MODO SOLO CRM (crm_only_mode = true). NO menciones ni sugieras Páginas, Blog, Menú, Catálogo ni Multimedia, porque están ocultos en su panel."
            : "PLAN ACTUAL: Esta cuenta tiene acceso completo al CRM y al gestor de Sitio Web (CMS).";

        $historyText = '';
        if (!empty($validated['history'])) {
            $lines = [];
            foreach ($validated['history'] as $turn) {
                $who = $turn['role'] === 'user' ? 'Usuario' : 'Asistente';
                $lines[] = "{$who}: {$turn['text']}";
            }
            $historyText = "CONVERSACIÓN RECIENTE:\n" . implode("\n", $lines) . "\n\n";
        }

        $prompt = <<<EOT
Eres el "Asistente de Ayuda del Panel" de Webicónica. Tu ÚNICA función es ayudar a los usuarios a entender y usar el panel de administración de forma clara, amable y sin tecnicismos innecesarios.

CONTEXTO DEL USUARIO ACTUAL:
- Pantalla donde está parado ahora mismo: {$currentPath}
- {$planNotice}

RUTAS REALES DISPONIBLES PARA ESTE USUARIO (USA ÚNICAMENTE ESTAS URLs EN `links`):
{$routesCatalogText}

MANUAL OFICIAL DEL PANEL:
{$manual}

REGLAS ESTRICTAS:
1. Responde SIEMPRE en español, de forma breve, directa y paso a paso (usa viñetas o números cortos cuando expliques un proceso).
2. Usa ÚNICAMENTE información que exista en el MANUAL OFICIAL DEL PANEL. Nunca inventes botones, pestañas ni funciones que no estén documentadas.
3. Si el usuario hace una pregunta fuera de tema (programación general, tareas personales, marketing externo, etc.), indícale amablemente que solo puedes ayudarle con el uso del panel de control.
4. Si el usuario reporta un error técnico (pantalla blanca, error 500, cobro duplicado, dominio caído) o pide algo que no está en el manual, marca `needs_human_support` como `true` y dile que use el botón de soporte por WhatsApp.
5. Si tu respuesta menciona una o dos secciones del panel a las que debe ir el usuario, inclúyelas en el arreglo `links` usando EXACTAMENTE las URLs de la lista "RUTAS REALES DISPONIBLES" (máximo 2 enlaces). Si no aplica, devuelve `links` vacío `[]`.

{$historyText}PREGUNTA DEL USUARIO:
{$validated['message']}
EOT;

        $schema = [
            'type'       => 'OBJECT',
            'properties' => [
                'reply' => ['type' => 'STRING'],
                'links' => [
                    'type'  => 'ARRAY',
                    'items' => [
                        'type'       => 'OBJECT',
                        'properties' => [
                            'label' => ['type' => 'STRING'],
                            'url'   => ['type' => 'STRING'],
                        ],
                        'required' => ['label', 'url'],
                    ],
                ],
                'needs_human_support' => ['type' => 'BOOLEAN'],
            ],
            'required' => ['reply', 'links', 'needs_human_support'],
        ];

        // Modelo ultra económico y sin cobro al tenant
        $model = 'gemini-3.5-flash-lite';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        try {
            $response = Http::timeout(35)->post($url, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
                'generationConfig' => [
                    'temperature'      => 0.2,
                    'maxOutputTokens'  => 900,
                    'responseMimeType' => 'application/json',
                    'responseSchema'   => $schema,
                ],
            ]);

            if ($response->failed()) {
                Log::warning('HelpChatController Gemini HTTP error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return response()->json([
                    'status'              => 'success',
                    'reply'               => 'En este momento tuve una breve interrupción al consultar la guía. Intenta de nuevo en unos segundos o contáctanos por WhatsApp.',
                    'links'               => [],
                    'needs_human_support' => true,
                ]);
            }

            $rawText = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
            $decoded = json_decode($rawText, true);

            if (!is_array($decoded) || empty($decoded['reply'])) {
                return response()->json([
                    'status'              => 'success',
                    'reply'               => 'No pude procesar bien esa consulta. ¿Podrías reformular tu pregunta o escribirnos por WhatsApp?',
                    'links'               => [],
                    'needs_human_support' => true,
                ]);
            }

            // Whitelist estricta: solo permitimos URLs reales existentes en el panel
            $allowedUrls = collect($availableRoutes)->pluck('url')->all();
            $safeLinks = collect($decoded['links'] ?? [])
                ->filter(fn ($item) => is_array($item) && !empty($item['url']) && in_array($item['url'], $allowedUrls, true))
                ->take(2)
                ->map(fn ($item) => [
                    'label' => mb_substr(trim((string) ($item['label'] ?? 'Ir a sección')), 0, 45),
                    'url'   => (string) $item['url'],
                ])
                ->values()
                ->all();

            return response()->json([
                'status'              => 'success',
                'reply'               => trim((string) $decoded['reply']),
                'links'               => $safeLinks,
                'needs_human_support' => (bool) ($decoded['needs_human_support'] ?? false),
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en HelpChatController: ' . $e->getMessage());

            return response()->json([
                'status'              => 'success',
                'reply'               => 'Ocurrió un problema temporal de conexión. Intenta de nuevo o escríbenos por WhatsApp para ayudarte al instante.',
                'links'               => [],
                'needs_human_support' => true,
            ]);
        }
    }

    protected function loadManual(): string
    {
        $path = resource_path('docs/admin-help.md');

        if (!File::exists($path)) {
            return 'Manual no encontrado. Indica al usuario que contacte a soporte por WhatsApp.';
        }

        $mtime = File::lastModified($path);

        return Cache::remember("admin_help_manual_md_{$mtime}", 86400, function () use ($path) {
            return File::get($path);
        });
    }

    protected function resolveAvailableAdminRoutes(bool $crmOnly): array
    {
        $candidates = [
            ['route' => 'dashboard',              'label' => 'Dashboard / Leads',     'cms_only' => false],
            ['route' => 'admin.crm.index',        'label' => 'CRM & Chatbot',         'cms_only' => false],
            ['route' => 'admin.integrations.index','label' => 'Integraciones & API',  'cms_only' => false],
            ['route' => 'admin.pages.index',      'label' => 'Páginas',               'cms_only' => true],
            ['route' => 'admin.pages.create',     'label' => 'Crear Nueva Página',    'cms_only' => true],
            ['route' => 'admin.menu.index',       'label' => 'Menús',                 'cms_only' => true],
            ['route' => 'admin.posts.index',      'label' => 'Blog / Artículos',      'cms_only' => true],
            ['route' => 'admin.products.index',   'label' => 'Catálogo de Productos', 'cms_only' => true],
            ['route' => 'admin.media.index',      'label' => 'Multimedia',            'cms_only' => true],
            ['route' => 'admin.settings.index',   'label' => 'Configuración Global',  'cms_only' => false],
            ['route' => 'admin.ai-wallet.index',  'label' => 'Saldo IA & Bolsas',     'cms_only' => false],
            ['route' => 'admin.billing.index',    'label' => 'Suscripción & Facturas','cms_only' => false],
        ];

        $resolved = [];
        foreach ($candidates as $item) {
            if ($crmOnly && $item['cms_only']) {
                continue;
            }
            if (Route::has($item['route'])) {
                $resolved[] = [
                    'label' => $item['label'],
                    'url'   => route($item['route'], [], false),
                ];
            }
        }

        return $resolved;
    }
}