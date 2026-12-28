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
use Illuminate\Support\Facades\Http;
use App\Services\AiWalletService;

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
        AiWalletService::forgetStatusCache($tenantId);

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
    /**
     * Genera la paleta de colores y pareja tipográfica con IA.
     * Soporta análisis visual del logotipo (recién subido en base64 o guardado en storage) + giro de negocio.
     */
    public function generateTheme(Request $request, GeminiService $gemini)
    {
        if (!$gemini->isEnabled()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'La Inteligencia Artificial está desactivada o falta configurar la API Key.'
            ], 403);
        }

        $contexto   = trim((string) $request->input('contexto', ''));
        $useLogo    = $request->boolean('use_logo');
        $logoBase64 = trim((string) $request->input('logo_base64', ''));
        $logoMime   = strtolower(trim((string) $request->input('logo_mime', '')));

        $extraParts    = [];
        $svgHint       = '';
        $logoAnalyzed  = false;
        $allowedMimes  = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

        if ($useLogo) {
            // 1. Prioridad: imagen recién seleccionada en el navegador (antes de guardar)
            if ($logoBase64 !== '' && $logoMime !== '') {
                if ($logoMime === 'image/jpg') {
                    $logoMime = 'image/jpeg';
                }

                if (in_array($logoMime, $allowedMimes, true) && strlen($logoBase64) <= 6_000_000) {
                    $extraParts[] = [
                        'inlineData' => [
                            'mimeType' => $logoMime,
                            'data'     => $logoBase64,
                        ],
                    ];
                    $logoAnalyzed = true;
                } elseif ($logoMime === 'image/svg+xml') {
                    $decodedSvg = base64_decode($logoBase64, true);
                    if ($decodedSvg !== false) {
                        $svgHint = "\nCÓDIGO SVG DEL LOGOTIPO (extrae sus colores y estilo visual):\n" . mb_substr($decodedSvg, 0, 6000);
                        $logoAnalyzed = true;
                    }
                }
            } else {
                // 2. Respaldo: logotipo ya guardado en storage del tenant actual
                $savedLogoPath = Setting::where('key', 'header_logo')->value('value');

                if ($savedLogoPath && Storage::disk('public')->exists($savedLogoPath)) {
                    $fullPath = Storage::disk('public')->path($savedLogoPath);
                    $detectedMime = strtolower((string) (mime_content_type($fullPath) ?: ''));

                    if ($detectedMime === 'image/jpg') {
                        $detectedMime = 'image/jpeg';
                    }

                    if (in_array($detectedMime, $allowedMimes, true) && filesize($fullPath) <= 4_500_000) {
                        $extraParts[] = [
                            'inlineData' => [
                                'mimeType' => $detectedMime,
                                'data'     => base64_encode(file_get_contents($fullPath)),
                            ],
                        ];
                        $logoAnalyzed = true;
                    } elseif ($detectedMime === 'image/svg+xml' || str_ends_with(strtolower($savedLogoPath), '.svg')) {
                        $svgContent = Storage::disk('public')->get($savedLogoPath);
                        if ($svgContent) {
                            $svgHint = "\nCÓDIGO SVG DEL LOGOTIPO (extrae sus colores y estilo visual):\n" . mb_substr($svgContent, 0, 6000);
                            $logoAnalyzed = true;
                        }
                    }
                }
            }
        }

        if ($contexto === '' && !$logoAnalyzed) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Selecciona un giro de negocio, descríbelo o sube un logotipo para analizarlo.'
            ], 422);
        }

        $contextBlock = $contexto !== ''
            ? "GIRO O DESCRIPCIÓN DEL NEGOCIO:\n\"{$contexto}\""
            : "GIRO O DESCRIPCIÓN DEL NEGOCIO:\nNo especificado; basa la identidad visual completamente en el logotipo adjunto.";

        $logoRules = $logoAnalyzed
            ? "ANÁLISIS DE LOGOTIPO (PRIORIDAD ALTA):\n- Extrae la paleta principal directamente de los colores dominantes y de acento del logotipo adjunto (evita inventar colores ajenos a la marca).\n- Observa el estilo tipográfico y personalidad del logotipo (geométrico, editorial/serif, moderno, industrial, orgánico, elegante) y sugiere una pareja de Google Fonts que armonice con él."
            : '';

        $prompt = <<<EOT
Actúa como un director de arte y diseñador UI/UX senior experto en Branding.
Genera una paleta de 4 colores armónicos en formato Hexadecimal (#RRGGBB) y una propuesta tipográfica de Google Fonts.

{$contextBlock}
{$logoRules}
{$svgHint}

REGLAS ESTRICTAS:
1. Respeta los colores del logotipo (si se adjuntó) y cualquier preferencia de atmósfera mencionada por el usuario.
2. "brandDark": color principal oscuro o de fuerte contraste (para encabezados, botones principales y fondos oscuros).
3. "brandLight": color de acento vibrante y armónico (para botones secundarios, íconos y resaltados).
4. "brandGray": tono neutro/gris legible para textos secundarios y subtítulos.
5. "brandBg": color de fondo base muy suave y limpio que haga resaltar la marca (o fondo oscuro solo si el usuario lo pidió explícitamente).
6. "font": tipografía de Google Fonts altamente legible para párrafos/contenido (ej. "Inter", "Plus Jakarta Sans", "DM Sans", "Poppins", "Montserrat").
7. "heading_font": tipografía de Google Fonts para encabezados H1–H6 que armonice con el logotipo y "font" (ej. "Playfair Display", "Space Grotesk", "Oswald", "Sora", "Bricolage Grotesque", o igual a "font" si conviene un estilo minimalista). Usa nombres exactos existentes en Google Fonts.
EOT;

        $schema = [
            'type'       => 'OBJECT',
            'properties' => [
                'brandDark'    => ['type' => 'STRING'],
                'brandLight'   => ['type' => 'STRING'],
                'brandGray'    => ['type' => 'STRING'],
                'brandBg'      => ['type' => 'STRING'],
                'font'         => ['type' => 'STRING'],
                'heading_font' => ['type' => 'STRING'],
            ],
            'required' => ['brandDark', 'brandLight', 'brandGray', 'brandBg', 'font', 'heading_font'],
        ];

        try {
            $aiData = $gemini->generate(
                $prompt,
                'settings_theme',
                null,
                $schema,
                0.7,
                $extraParts
            );

            if (!empty($aiData['brandDark']) && !empty($aiData['font'])) {
                if (
                    !empty($aiData['heading_font'])
                    && strcasecmp(trim($aiData['heading_font']), trim($aiData['font'])) === 0
                ) {
                    $aiData['heading_font'] = '';
                }

                return response()->json([
                    'status'        => 'success',
                    'logo_analyzed' => $logoAnalyzed,
                    'data'          => $aiData,
                ]);
            }

            return response()->json([
                'status'  => 'error',
                'message' => 'La IA no devolvió un formato de colores válido.'
            ], 500);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Error de IA: ' . $e->getMessage()
            ], 500);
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

    /**
     * Devuelve el catálogo completo de Google Fonts (cacheado 14 días) con pesos exactos por familia.
     * Usa ?refresh=1 para forzar la actualización desde Google Fonts.
     */
    public function googleFonts(Request $request)
    {
        $cacheKey = 'google_fonts_catalog_v1';

        if ($request->boolean('refresh')) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && count($cached) > 0) {
            return response()->json([
                'status' => 'success',
                'source' => 'cache',
                'total'  => count($cached),
                'fonts'  => $cached,
            ]);
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['Accept' => 'application/json'])
                ->get('https://fonts.google.com/metadata/fonts');

            if ($response->successful()) {
                // Quitar posible prefijo de seguridad XSSI )]}'
                $rawBody = preg_replace('/^\)\]\}\'\s*/', '', ltrim($response->body()));
                $decoded = json_decode((string) $rawBody, true);
                $items   = $decoded['familyMetadataList'] ?? [];

                $catalog = [];

                foreach ($items as $item) {
                    $family = trim((string) ($item['family'] ?? ''));
                    if ($family === '') {
                        continue;
                    }

                    $catRaw = strtolower(str_replace('_', ' ', trim((string) ($item['category'] ?? 'sans serif'))));
                    $category = match ($catRaw) {
                        'sans serif', 'sans-serif' => 'sans-serif',
                        'serif'                    => 'serif',
                        'display'                  => 'display',
                        'handwriting'              => 'handwriting',
                        'monospace'                => 'monospace',
                        default                    => 'sans-serif',
                    };

                    $encodedFamily = urlencode($family);
                    $isVariable    = false;
                    $weightsLabel  = '400';
                    $cssQuery      = $encodedFamily;

                    // 1. Si es fuente variable con eje 'wght', usar sintaxis de rango min..max
                    $wghtAxis = null;
                    foreach ($item['axes'] ?? [] as $axis) {
                        if (($axis['tag'] ?? '') === 'wght') {
                            $wghtAxis = $axis;
                            break;
                        }
                    }

                    if (is_array($wghtAxis) && isset($wghtAxis['min'], $wghtAxis['max'])) {
                        $min = (int) floor((float) $wghtAxis['min']);
                        $max = (int) ceil((float) $wghtAxis['max']);
                        if ($min > 0 && $max >= $min) {
                            $isVariable   = true;
                            $weightsLabel = $min === $max ? (string) $min : "{$min}–{$max} (var)";
                            $cssQuery     = $min === $max
                                ? "{$encodedFamily}:wght@{$min}"
                                : "{$encodedFamily}:wght@{$min}..{$max}";
                        }
                    }

                    // 2. Si es fuente estática, tomar únicamente los pesos reales disponibles (sin itálicas)
                    if (!$isVariable) {
                        $staticWeights = [];
                        foreach (array_keys($item['fonts'] ?? []) as $styleKey) {
                            $keyStr = (string) $styleKey;
                            if (preg_match('/^[1-9]00$/', $keyStr)) {
                                $staticWeights[] = (int) $keyStr;
                            }
                        }

                        $staticWeights = array_values(array_unique($staticWeights));
                        sort($staticWeights, SORT_NUMERIC);

                        if (count($staticWeights) === 1) {
                            $w = $staticWeights[0];
                            $weightsLabel = (string) $w;
                            $cssQuery = $w === 400 ? $encodedFamily : "{$encodedFamily}:wght@{$w}";
                        } elseif (count($staticWeights) > 1) {
                            $preferred = array_values(array_intersect($staticWeights, [300, 400, 500, 600, 700, 800, 900]));
                            $finalWeights = !empty($preferred) ? $preferred : $staticWeights;
                            $weightsLabel = $finalWeights[0] . '–' . end($finalWeights);
                            $cssQuery = "{$encodedFamily}:wght@" . implode(';', $finalWeights);
                        }
                    }

                    $catalog[] = [
                        'family'        => $family,
                        'category'      => $category,
                        'is_variable'   => $isVariable,
                        'weights_label' => $weightsLabel,
                        'css_query'     => $cssQuery,
                        'popularity'    => (int) ($item['popularity'] ?? 99999),
                    ];
                }

                // Ordenar por popularidad real (las más usadas primero)
                usort($catalog, fn (array $a, array $b) => $a['popularity'] <=> $b['popularity']);

                // Cachear solo si llegó el catálogo real (evita cachear un respaldo vacío)
                if (count($catalog) > 100) {
                    Cache::put($cacheKey, $catalog, now()->addDays(14));

                    return response()->json([
                        'status' => 'success',
                        'source' => 'google_live',
                        'total'  => count($catalog),
                        'fonts'  => $catalog,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Si no hay conexión externa (ej. Laragon offline), responder con el catálogo local de respaldo
        }

        $fallback = $this->fallbackGoogleFonts();

        return response()->json([
            'status' => 'success',
            'source' => 'fallback',
            'total'  => count($fallback),
            'fonts'  => $fallback,
        ]);
    }

    /**
     * Respaldo local en caso de que el servidor no pueda conectar con fonts.google.com.
     */
    protected function fallbackGoogleFonts(): array
    {
        $list = [
            // Sans Serif
            ['Plus Jakarta Sans', 'sans-serif', 'Plus+Jakarta+Sans:wght@200..800', '200–800 (var)'],
            ['Inter',             'sans-serif', 'Inter:wght@400;500;600;700;800',  '400–800'],
            ['Figtree',           'sans-serif', 'Figtree:wght@300..900',           '300–900 (var)'],
            ['Outfit',            'sans-serif', 'Outfit:wght@400;500;600;700;800;900', '400–900'],
            ['Manrope',           'sans-serif', 'Manrope:wght@200..800',           '200–800 (var)'],
            ['Poppins',           'sans-serif', 'Poppins:wght@400;500;600;700',    '400–700'],
            ['Roboto',            'sans-serif', 'Roboto:wght@400;700',             '400–700'],
            ['Work Sans',         'sans-serif', 'Work+Sans:wght@100..900',         '100–900 (var)'],
            ['Albert Sans',       'sans-serif', 'Albert+Sans:wght@100..900',       '100–900 (var)'],
            ['Karla',             'sans-serif', 'Karla:wght@200..800',             '200–800 (var)'],
            ['Bricolage Grotesque','sans-serif','Bricolage+Grotesque:wght@200..800','200–800 (var)'],
            ['Schibsted Grotesk', 'sans-serif', 'Schibsted+Grotesk:wght@400..900', '400–900 (var)'],
            ['Montserrat',        'sans-serif', 'Montserrat',                      'Estándar'],
            ['DM Sans',           'sans-serif', 'DM+Sans',                         'Estándar'],
            ['Open Sans',         'sans-serif', 'Open+Sans',                       'Estándar'],
            ['Lato',              'sans-serif', 'Lato',                            'Estándar'],
            ['Nunito',            'sans-serif', 'Nunito',                          'Estándar'],
            ['Raleway',           'sans-serif', 'Raleway',                         'Estándar'],
            ['Space Grotesk',     'sans-serif', 'Space+Grotesk',                   'Estándar'],
            // Serif
            ['Playfair Display',  'serif',      'Playfair+Display',                'Estándar'],
            ['Merriweather',      'serif',      'Merriweather',                    'Estándar'],
            ['Lora',              'serif',      'Lora',                            'Estándar'],
            ['Source Serif 4',    'serif',      'Source+Serif+4',                  'Estándar'],
            // Display
            ['Oswald',            'display',    'Oswald',                          'Estándar'],
            ['Bebas Neue',        'display',    'Bebas+Neue',                      'Estándar'],
            ['Syne',              'display',    'Syne',                            'Estándar'],
            ['Archivo Black',     'display',    'Archivo+Black',                   'Estándar'],
            ['Righteous',         'display',    'Righteous',                       'Estándar'],
            // Handwriting
            ['Dancing Script',    'handwriting','Dancing+Script',                  'Estándar'],
            ['Pacifico',          'handwriting','Pacifico',                        'Estándar'],
            // Monospace
            ['IBM Plex Mono',     'monospace',  'IBM+Plex+Mono:wght@400;500;600;700', '400–700'],
            ['JetBrains Mono',    'monospace',  'JetBrains+Mono',                  'Estándar'],
            ['Fira Code',         'monospace',  'Fira+Code',                       'Estándar'],
        ];

        $out = [];
        foreach ($list as $i => [$family, $cat, $query, $label]) {
            $out[] = [
                'family'        => $family,
                'category'      => $cat,
                'is_variable'   => str_contains($query, '..'),
                'weights_label' => $label,
                'css_query'     => $query,
                'popularity'    => $i + 1,
            ];
        }

        return $out;
    }
}