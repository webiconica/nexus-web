<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Services\GeminiService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Muestra el formulario con las configuraciones del tenant activo.
     */
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $aiModels = GeminiService::availableModels();
        $aiSummary = GeminiService::getUsageSummary();

        // Menú real del sitio para alimentar el Previsualizador en Vivo
        $previewMenu = [];
        if (class_exists(MenuItem::class) && Schema::hasTable('menu_items')) {
            try {
                $previewMenu = MenuItem::getTree('header');
            } catch (\Throwable $e) {
                $previewMenu = [];
            }
        }

        return view('admin.settings.index', compact('settings', 'aiModels', 'aiSummary', 'previewMenu'));
    }

    /**
     * Procesa y guarda las configuraciones enviadas desde el formulario.
     */
    public function update(Request $request)
    {
        $tenant = TenantContext::current();
        $tenantId = TenantContext::id();
        $isSuperAdmin = Auth::check() && Auth::user()->hasRole('Super Admin');

        $activeTab = $request->input('_active_tab', 'generales');
        $data = $request->except(['_token', '_method', '_active_tab']);

        // Proteger campos críticos frente a usuarios que no son Super Admin
        if (!$isSuperAdmin) {
            unset($data['ai_usd_to_mxn']);

            if ($tenant && !$tenant->ai_allow_byok) {
                unset($data['gemini_api_key']);
            }
        }

        // 1. Switches booleanos (usa boolean() para soportar hidden value="0" + checkbox value="1")
        $booleanKeys = [
            'ai_enabled',
            'chatbot_enabled',
            'header_sticky',
            'header_show_cta',
            'header_topbar_enabled',
            'header_show_brand_text',
            'header_logo_overflow',
            'header_show_cart',
            'footer_show_socials',
            'footer_show_contact',
            'footer_show_brand_text',
            'footer_show_recent_posts',
            'footer_show_product_categories',
            'footer_show_cart_link',
            'blog_auto_drafts_enabled',
            'blog_auto_ideate_enabled',
            'home_show_custom_hero',
        ];

        foreach ($booleanKeys as $boolKey) {
            // Evita apagar switches de pestañas que no fueron renderizadas para este rol
            if (!$request->has($boolKey)) {
                continue;
            }

            Setting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $boolKey],
                ['value' => $request->boolean($boolKey) ? '1' : '0', 'type' => 'text']
            );
            unset($data[$boolKey]);
        }

        // 2. Archivos aislados por tenant y campos dinámicos
        $storageFolder = "tenants/{$tenantId}/settings";

        foreach ($data as $key => $value) {
            if ($request->hasFile($key)) {
                $file = $request->file($key);
                $oldSetting = Setting::where('tenant_id', $tenantId)
                    ->where('key', $key)
                    ->first();

                if ($oldSetting && $oldSetting->value) {
                    Storage::disk('public')->delete($oldSetting->value);
                }

                $fileName = $key . '_' . time() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs($storageFolder, $fileName, 'public');

                Setting::updateOrCreate(
                    ['tenant_id' => $tenantId, 'key' => $key],
                    ['value' => $path, 'type' => 'image']
                );
            } else {
                $type = str_ends_with($key, '_scripts') ? 'code' : 'text';
                $cleanValue = is_array($value)
                    ? json_encode($value, JSON_UNESCAPED_UNICODE)
                    : (string) ($value ?? '');

                Setting::updateOrCreate(
                    ['tenant_id' => $tenantId, 'key' => $key],
                    ['value' => $cleanValue, 'type' => $type]
                );
            }
        }

        // 3. Limpiar caché específica del tenant activo
        Cache::forget('global_settings');
        Cache::forget("global_settings_tenant_{$tenantId}");
        Cache::forget("nav_store_categories_tenant_{$tenantId}");
        Cache::forget("nav_blog_categories_tenant_{$tenantId}");
        Cache::forget("footer_recent_posts_tenant_{$tenantId}");

        return redirect()
            ->back()
            ->with('success', '¡Configuración global actualizada correctamente!')
            ->with('active_tab', $activeTab);
    }

    public function testAiConnection(Request $request, GeminiService $gemini)
    {
        $result = $gemini->testConnection($request->input('api_key'));
        return response()->json($result);
    }

    public function resetAiUsage()
    {
        $isSuperAdmin = Auth::check() && Auth::user()->hasRole('Super Admin');
        $hasOwnKey = trim((string) Setting::where('key', 'gemini_api_key')->value('value')) !== '';

        if (!$isSuperAdmin && !$hasOwnKey) {
            return back()
                ->with('error', 'Solo el administrador de la plataforma puede reiniciar el saldo incluido.')
                ->with('active_tab', 'ia');
        }

        // Usar delete() en lugar de truncate() para respetar el filtro tenant_id de BelongsToTenant
        $query = AiUsageLog::query();
        if (!$isSuperAdmin) {
            $query->where('key_source', 'byok');
        }
        $query->delete();

        return back()
            ->with('success', 'El historial de consumo de IA de este sitio ha sido reiniciado a $0.00 MXN.')
            ->with('active_tab', 'ia');
    }

    /**
     * Genera la paleta de colores y tipografía con IA según el giro o descripción del negocio.
     */
    public function generateTheme(Request $request, GeminiService $gemini)
    {
        $contexto = trim((string) $request->input('contexto', ''));

        if ($contexto === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Por favor selecciona o describe el giro de tu negocio.',
            ], 422);
        }

        if (!$gemini->isEnabled()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'El motor de IA está desactivado o no hay una API Key disponible.',
            ], 400);
        }

        $prompt = <<<EOT
Actúa como un director de arte y diseñador UI/UX experto en Branding.
Genera una paleta de 4 colores armónicos en formato Hexadecimal (#RRGGBB) y elige la mejor tipografía para el siguiente giro o descripción de negocio:
"{$contexto}"

REGLAS ESTRICTAS:
1. Respeta cualquier preferencia de color o atmósfera que el usuario haya mencionado en su descripción.
2. El campo "brandDark" debe ser el color principal oscuro o de fuerte contraste (para fondos principales oscuros o textos titulares).
3. El campo "brandLight" debe ser el color de acento vibrante (para botones, íconos y llamados a la acción).
4. El campo "brandGray" debe ser un tono neutro/gris armónico para textos secundarios.
5. El campo "brandBg" debe ser el color de fondo base del sitio.
6. El campo "font" DEBE ser exactamente una de estas opciones: "Plus Jakarta Sans", "Inter", "Montserrat", "Poppins", "Space Grotesk", "Playfair Display", "Oswald".
EOT;

        $schema = [
            'type'       => 'OBJECT',
            'properties' => [
                'brandDark'  => ['type' => 'STRING'],
                'brandLight' => ['type' => 'STRING'],
                'brandGray'  => ['type' => 'STRING'],
                'brandBg'    => ['type' => 'STRING'],
                'font'       => ['type' => 'STRING'],
            ],
            'required' => ['brandDark', 'brandLight', 'brandGray', 'brandBg', 'font'],
        ];

        try {
            $aiData = $gemini->generate(
                $prompt,
                'settings_theme',
                null,
                $schema
            );

            if (!empty($aiData['brandDark']) && !empty($aiData['font'])) {
                return response()->json([
                    'status' => 'success',
                    'data'   => $aiData,
                ]);
            }

            return response()->json([
                'status'  => 'error',
                'message' => 'La IA no devolvió un formato de colores válido.',
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Redacta o ajusta la descripción principal del sitio web con IA.
     */
    public function generateDescription(Request $request, GeminiService $gemini)
    {
        $siteName    = trim((string) $request->input('site_name', ''));
        $currentDesc = trim((string) $request->input('current_description', ''));
        $tone        = trim((string) $request->input('tone', 'seo'));
        $instruction = trim((string) $request->input('instruction', ''));

        if ($siteName === '' && $currentDesc === '' && $instruction === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Escribe al menos el nombre del sitio, una descripción base o una indicación para la IA.',
            ], 422);
        }

        if (!$gemini->isEnabled()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'El motor de IA está desactivado o no hay una API Key disponible.',
            ], 400);
        }

        $toneMap = [
            'seo'         => 'Optimizada para SEO (meta description), clara, directa y con palabras clave naturales.',
            'persuasivo'  => 'Comercial y persuasiva, enfocada en beneficios concretos y conversión de clientes.',
            'corporativo' => 'Profesional, formal y orientada a transmitir confianza y autoridad.',
            'cercano'     => 'Cercana, moderna, humana y fácil de entender.',
        ];

        $toneRule = $toneMap[$tone] ?? $toneMap['seo'];

        $prompt = <<<EOT
Actúa como un copywriter senior y especialista en SEO.
Redacta o mejora la "Descripción principal del sitio web" en español para el siguiente negocio:

- Nombre del sitio / marca: "{$siteName}"
- Descripción actual (si existe): "{$currentDesc}"
- Estilo / enfoque deseado: {$toneRule}
- Instrucción adicional del usuario: "{$instruction}"

REGLAS ESTRICTAS:
1. Devuelve un único párrafo limpio (sin comillas envolventes, sin emojis, sin viñetas ni etiquetas HTML).
2. Mantén una longitud ideal de entre 125 y 165 caracteres (perfecta para meta description de Google y pie de página).
3. Si el usuario escribió una instrucción adicional (ciudad, servicios, diferenciadores o ajustes específicos), incorpórala de forma natural.
4. Evita frases genéricas vacías si hay información específica de la marca o de la instrucción.
EOT;

        $schema = [
            'type'       => 'OBJECT',
            'properties' => [
                'description' => ['type' => 'STRING'],
            ],
            'required' => ['description'],
        ];

        try {
            $aiData = $gemini->generate(
                $prompt,
                'settings_description',
                null,
                $schema
            );

            $description = trim((string) ($aiData['description'] ?? ''));

            if ($description !== '') {
                return response()->json([
                    'status' => 'success',
                    'data'   => [
                        'description' => $description,
                    ],
                ]);
            }

            return response()->json([
                'status'  => 'error',
                'message' => 'La IA no devolvió una descripción válida.',
            ], 500);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}