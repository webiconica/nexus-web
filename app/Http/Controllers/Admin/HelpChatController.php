<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModuleManager;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

class HelpChatController extends Controller
{
    /**
     * Filtra las guías disponibles según crm_only_mode y módulos activos del tenant.
     */
    public static function availableGuides(): array
    {
        $tenant  = TenantContext::current();
        $crmOnly = (bool) ($tenant?->crm_only_mode ?? false);
        $all     = config('help_guides', []);
        $result  = [];

        foreach ($all as $slug => $guide) {
            if ($crmOnly && !empty($guide['web_only'])) {
                continue;
            }

            if (!empty($guide['module']) && class_exists(ModuleManager::class)) {
                if (!ModuleManager::isEnabled($guide['module'], $tenant)) {
                    continue;
                }
            }

            $result[$slug] = array_merge($guide, ['slug' => $slug]);
        }

        return $result;
    }

    /**
     * Detecta la guía más relevante para la ruta actual del usuario.
     */
    public static function resolveDefaultSlug(?string $routeName): string
    {
        $guides = self::availableGuides();
        if (empty($guides)) {
            return '';
        }

        if ($routeName) {
            foreach ($guides as $slug => $guide) {
                foreach ($guide['routes'] ?? [] as $pattern) {
                    if (\Illuminate\Support\Str::is($pattern, $routeName)) {
                        return $slug;
                    }
                }
            }
        }

        return array_key_first($guides);
    }

    /**
     * Devuelve el HTML renderizado de una guía Blade específica bajo demanda.
     */
    public function showGuide(string $slug): JsonResponse
    {
        $guides = self::availableGuides();
        abort_unless(isset($guides[$slug]), 404);

        $guide = $guides[$slug];
        $viewName = $guide['view'] ?? '';

        if ($viewName && view()->exists($viewName)) {
            $html = view($viewName, [
                'guide'  => $guide,
                'tenant' => TenantContext::current(),
            ])->render();
        } else {
            $summary = e($guide['ai_summary'] ?? 'Guía en construcción.');
            $html = "<div class='p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-700 leading-relaxed'>{$summary}</div>";
        }

        $actionUrl = (!empty($guide['route_name']) && Route::has($guide['route_name']))
            ? route($guide['route_name'])
            : null;

        return response()->json([
            'ok'         => true,
            'slug'       => $slug,
            'title'      => $guide['title'],
            'category'   => $guide['category'] ?? 'Guía',
            'icon'       => $guide['icon'] ?? 'fa-solid fa-book',
            'action_url' => $actionUrl,
            'html'       => $html,
        ]);
    }

    /**
     * Chat IA de soporte del panel (NO descuenta saldo de la billetera del cliente).
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message'      => 'required|string|max:1200',
            'current_path' => 'nullable|string|max:255',
            'history'      => 'nullable|array|max:8',
        ]);

        $apiKey = trim((string) config('services.gemini.key', ''));
        if ($apiKey === '') {
            return response()->json([
                'ok'      => false,
                'reply'   => 'El asistente de ayuda no está disponible en este momento. Contacta a soporte por WhatsApp.',
                'links'   => [],
                'guide_slug' => null,
                'needs_human_support' => true,
            ], 503);
        }

        $guides = self::availableGuides();
        $tenant = TenantContext::current();
        $siteName = $tenant?->name ?? config('app.name', 'CMS Webicónica');

        // Construir conocimiento compacto solo con las guías/módulos activos del sitio
        $knowledgeLines = [];
        $validSlugs = [];
        foreach ($guides as $slug => $g) {
            $validSlugs[] = $slug;
            $knowledgeLines[] = "- [slug: {$slug}] {$g['title']}: {$g['ai_summary']}";
        }
        $knowledgeText = implode("\n", $knowledgeLines);

        // Rutas reales del panel para enlaces clicables seguros
        $availableRoutes = collect([
            'admin.settings.index'     => 'Configuración Global',
            'admin.pages.index'        => 'Páginas',
            'admin.menu.index'         => 'Menú Principal',
            'admin.media.index'        => 'Multimedia',
            'admin.modules.index'      => 'Módulos y Add-ons',
            'admin.crm.index'          => 'CRM & Prospectos',
            'admin.integrations.index' => 'Integraciones & API',
            'admin.ai-wallet.index'    => 'Saldo IA & Bolsas',
            'admin.billing.index'      => 'Suscripción & Facturas',
        ])->filter(fn ($label, $name) => Route::has($name))
          ->map(fn ($label, $name) => "{$name} => {$label}")
          ->implode("\n");

        $historyText = '';
        foreach ($validated['history'] ?? [] as $turn) {
            $role = ($turn['role'] ?? '') === 'user' ? 'Usuario' : 'Asistente';
            $txt  = mb_substr(trim((string) ($turn['text'] ?? '')), 0, 300);
            if ($txt !== '') {
                $historyText .= "{$role}: {$txt}\n";
            }
        }

        $currentPath = $validated['current_path'] ?? '/';
        $validSlugsStr = implode(', ', $validSlugs);

        $prompt = <<<EOT
Eres el asistente oficial de ayuda dentro del panel de administración de CMS Webicónica (sitio activo: "{$siteName}", pantalla actual: "{$currentPath}").

REGLAS:
1. Responde en español, claro, amable y directo (máximo 3-4 líneas).
2. Usa ÚNICAMENTE los módulos y guías disponibles en este sitio:
{$knowledgeText}
3. Si existe una guía visual exacta para la duda del usuario, pon su slug exacto en "guide_slug" (solo valores permitidos: {$validSlugsStr}; si ninguna aplica, usa "").
4. Si ayuda ir a otra pantalla, sugiere máximo 2 rutas en "links" usando ÚNICAMENTE estos route_name exactos:
{$availableRoutes}
5. Marca "needs_human_support" = true solo si reporta un error técnico, problema de cobro o pide hablar con una persona.

CONVERSACIÓN PREVIA:
{$historyText}
PREGUNTA ACTUAL DEL USUARIO:
{$validated['message']}
EOT;

        $schema = [
            'type'       => 'OBJECT',
            'properties' => [
                'reply' => ['type' => 'STRING'],
                'guide_slug' => ['type' => 'STRING'],
                'needs_human_support' => ['type' => 'BOOLEAN'],
                'links' => [
                    'type'  => 'ARRAY',
                    'items' => [
                        'type'       => 'OBJECT',
                        'properties' => [
                            'route_name' => ['type' => 'STRING'],
                            'label'      => ['type' => 'STRING'],
                        ],
                        'required' => ['route_name', 'label'],
                    ],
                ],
            ],
            'required' => ['reply', 'guide_slug', 'needs_human_support', 'links'],
        ];

        try {
            $model = 'gemini-3.5-flash-lite';
            $url   = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

            $response = Http::timeout(25)->post($url, [
                'contents'         => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'temperature'      => 0.3,
                    'maxOutputTokens'  => 800,
                    'responseMimeType' => 'application/json',
                    'responseSchema'   => $schema,
                ],
            ]);

            if ($response->failed()) {
                throw new \RuntimeException('Error al consultar Gemini.');
            }

            $raw = $response->json('candidates.0.content.parts.0.text', '{}');
            $data = json_decode($raw, true) ?: [];

            $guideSlug = trim((string) ($data['guide_slug'] ?? ''));
            if ($guideSlug !== '' && !isset($guides[$guideSlug])) {
                $guideSlug = '';
            }

            $safeLinks = [];
            foreach (($data['links'] ?? []) as $lnk) {
                $rName = $lnk['route_name'] ?? '';
                if ($rName && Route::has($rName)) {
                    $safeLinks[] = [
                        'label' => $lnk['label'] ?? $rName,
                        'url'   => route($rName),
                    ];
                }
            }

            return response()->json([
                'ok'                  => true,
                'reply'               => $data['reply'] ?? 'No pude generar una respuesta en este momento.',
                'guide_slug'          => $guideSlug !== '' ? $guideSlug : null,
                'guide_title'         => $guideSlug !== '' ? ($guides[$guideSlug]['title'] ?? null) : null,
                'links'               => array_slice($safeLinks, 0, 2),
                'needs_human_support' => (bool) ($data['needs_human_support'] ?? false),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok'                  => false,
                'reply'               => 'Hubo un problema temporal al consultar la ayuda. Puedes revisar las guías paso a paso en la pestaña "Guía" o escribirnos por WhatsApp.',
                'guide_slug'          => null,
                'links'               => [],
                'needs_human_support' => true,
            ], 500);
        }
    }
}