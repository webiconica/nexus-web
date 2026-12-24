<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiInsufficientBalanceException;
use App\Http\Controllers\Controller;
use App\Models\PostCategory;
use App\Models\Setting;
use App\Services\GeminiService;
use Exception;
use Illuminate\Http\Request;

class AiContentController extends Controller
{
    /**
     * Generación completa (Páginas, Posts o Productos)
     */
    public function generate(Request $request, GeminiService $gemini)
    {
        if (!$gemini->isEnabled()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'La Inteligencia Artificial está desactivada o falta configurar la API Key en Configuración Global.',
            ], 403);
        }

        // Evitar corte de PHP cuando se genera contenido HTML + portada IA en la misma petición
        @set_time_limit(180);

        $validated = $request->validate([
            'module'                         => 'required|in:posts,pages,products',
            'topic'                          => 'required|string|max:500',
            'description'                    => 'nullable|string|max:1500',
            'keywords'                       => 'nullable|string|max:255',
            'model'                          => 'required|string',
            'generate_content'               => 'boolean',
            'generate_meta'                  => 'boolean',
            'generate_image'                 => 'boolean',
            'selected_images'                => 'nullable|array',
            'selected_images.*'              => 'string',
            'selected_images_meta'           => 'nullable|array',
            'selected_images_meta.*.url'     => 'required_with:selected_images_meta|string',
            'selected_images_meta.*.note'    => 'nullable|string|max:500',
            'selected_videos'                => 'nullable|array',
            'selected_videos.*.url'          => 'required_with:selected_videos|string',
            'selected_videos.*.title'        => 'nullable|string|max:500',
            // Estructura guiada para Páginas
            'blocks'                         => 'nullable|array',
            'blocks.*'                       => 'string',
            'services_list'                  => 'nullable|array',
            'steps_list'                     => 'nullable|array',
            'pricing_list'                   => 'nullable|array',
            'faqs_list'                      => 'nullable|array',
            'team_list'                      => 'nullable|array',
            // Opciones guiadas para Blog
            'post_style'                     => 'nullable|string',
            'post_extras'                    => 'nullable|array',
        ]);

        $module     = $validated['module'];
        $genContent = $request->boolean('generate_content');
        $genMeta    = $request->boolean('generate_meta');
        $genImage   = $request->boolean('generate_image');

        if (!$genContent && !$genMeta && !$genImage) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Selecciona al menos una opción para generar (Contenido, Metadatos SEO o Imagen).',
            ], 422);
        }

        try {
            $result         = [];
            $promptParts    = [];
            $properties     = [];
            $required       = [];
            $blogCategories = collect();

            $promptKey = match ($module) {
                'pages'    => 'ai_prompt_pages',
                'products' => 'ai_prompt_products',
                default    => 'ai_prompt_posts',
            };

            $baseInstruction = Setting::where('key', $promptKey)->value('value')
                ?? 'Eres un experto copywriter y desarrollador web. Usa HTML limpio con clases de Tailwind CSS y Alpine.js.';

            $promptParts[] = $baseInstruction;

            // Inyectar contexto de marca (tailwind.config + contraste dinámico), directorio de contacto/redes y Turnstile
            $siteContext = $this->buildSiteContextForPrompt();
            if (!empty($siteContext)) {
                $promptParts[] = $siteContext;
            }

            $promptParts[] = "MÓDULO DESTINO: " . strtoupper($module);
            $promptParts[] = "TÍTULO O TEMA PRINCIPAL: " . $validated['topic'];

            if (!empty($validated['description'])) {
                $promptParts[] = "CONTEXTO / DETALLES ADICIONALES: " . $validated['description'];
            }

            if (!empty($validated['keywords'])) {
                $promptParts[] = "PALABRAS CLAVE OBJETIVO: " . $validated['keywords'];
            }

            if ($genContent) {
                $mediaBlock = $this->buildMediaInstructionsBlock($validated);
                if ($mediaBlock !== '') {
                    $promptParts[] = $mediaBlock;
                }

                if ($module === 'pages') {
                    $promptParts[] = $this->buildPagesBlueprint($validated);
                } else {
                    $promptParts[] = $this->buildPostsBlueprint($validated);
                }

                $properties['title']   = ['type' => 'STRING'];
                $properties['content'] = ['type' => 'STRING'];
                $required[] = 'title';
                $required[] = 'content';

                if ($module === 'posts') {
                    $properties['excerpt'] = ['type' => 'STRING'];
                    $required[] = 'excerpt';

                    $blogCategories = PostCategory::where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->get(['id', 'name', 'description']);

                    if ($blogCategories->isNotEmpty()) {
                        $catLines = $blogCategories->map(function ($c) {
                            $desc = $c->description ? " — {$c->description}" : '';
                            return "- ID {$c->id}: {$c->name}{$desc}";
                        })->implode("\n");

                        $promptParts[] = <<<EOT
CLASIFICACIÓN DE CATEGORÍA (OBLIGATORIO):
Elige la categoría más adecuada para este artículo EXCLUSIVAMENTE de esta lista y devuelve su ID numérico exacto en `post_category_id` (o `0` si ninguna encaja):
{$catLines}
EOT;

                        $properties['post_category_id'] = ['type' => 'INTEGER'];
                        $required[] = 'post_category_id';
                    }
                }
            }

            if ($genMeta) {
                $promptParts[] = "INSTRUCCIÓN SEO: Genera metadatos optimizados para buscadores: slug amigable en minúsculas con guiones (slug), meta_title (máx 60 caracteres), meta_description (máx 155 caracteres) y meta_keywords separadas por comas.";

                $properties['slug']             = ['type' => 'STRING'];
                $properties['meta_title']       = ['type' => 'STRING'];
                $properties['meta_description'] = ['type' => 'STRING'];
                $properties['meta_keywords']    = ['type' => 'STRING'];

                $required = array_merge($required, ['slug', 'meta_title', 'meta_description', 'meta_keywords']);
            }

            if ($genImage) {
                $promptParts[] = "INSTRUCCIÓN VISUAL: Escribe un prompt detallado en INGLÉS (image_prompt) para generar una fotografía o ilustración profesional de portada acorde al tema, sin texto incrustado.";
                $properties['image_prompt'] = ['type' => 'STRING'];
                $required[] = 'image_prompt';
            }

            $schema = [
                'type'       => 'OBJECT',
                'properties' => $properties,
                'required'   => array_values(array_unique($required)),
            ];

            $aiData = $gemini->generate(
                implode("\n\n", $promptParts),
                $module,
                $validated['model'],
                $schema
            );

            // Validar que la categoría sugerida por la IA pertenezca al tenant actual
            if ($module === 'posts' && array_key_exists('post_category_id', $aiData)) {
                $validIds    = $blogCategories->pluck('id')->map(fn ($id) => (int) $id)->all();
                $suggestedId = (int) $aiData['post_category_id'];
                $aiData['post_category_id'] = in_array($suggestedId, $validIds, true) ? $suggestedId : null;
            }

            // Respaldo automático de Turnstile si se generó contenido con <form>
            if (!empty($aiData['content'])) {
                $aiData['content'] = $this->ensureTurnstileInForms($aiData['content']);
            }

            $result = array_merge($result, $aiData);

            if ($genImage && !empty($result['image_prompt'])) {
                try {
                    $result['image_url'] = $gemini->generateImage(
                        $result['image_prompt'],
                        $validated['topic'],
                        $module
                    );
                } catch (AiInsufficientBalanceException $imgBalEx) {
                    if (!$genContent && !$genMeta) {
                        throw $imgBalEx;
                    }
                    $result['image_warning'] = $imgBalEx->getMessage();
                } catch (Exception $imgEx) {
                    if (!$genContent && !$genMeta) {
                        throw $imgEx;
                    }
                    $result['image_warning'] = 'No se pudo generar la imagen: ' . $imgEx->getMessage();
                }
            }

            return response()->json([
                'status' => 'success',
                'data'   => $result,
            ]);

        } catch (AiInsufficientBalanceException $e) {
            return response()->json([
                'status'       => 'error',
                'wallet_empty' => true,
                'wallet_url'   => route('admin.ai-wallet.index'),
                'message'      => $e->getMessage(),
            ], 402);

        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generación Modular por Bloques Individuales (Para construir o editar páginas sección por sección)
     */
    public function generateModule(Request $request, GeminiService $gemini)
    {
        if (!$gemini->isEnabled()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'La Inteligencia Artificial está desactivada o falta configurar la API Key.',
            ], 403);
        }

        $validated = $request->validate([
            'group'                        => 'required|in:hero,services,corporate_info,pricing,steps,interactive_trust,contact,custom_free',
            'variant'                      => 'required|string|max:60',
            'model'                        => 'required|string',
            'page_title'                   => 'nullable|string|max:255',
            'previous_bg'                  => 'nullable|in:light,dark,accent',
            'selected_images'              => 'nullable|array',
            'selected_images.*'            => 'string',
            'selected_images_meta'         => 'nullable|array',
            'selected_images_meta.*.url'   => 'required_with:selected_images_meta|string',
            'selected_images_meta.*.note'  => 'nullable|string|max:500',
            'selected_videos'              => 'nullable|array',
            'selected_videos.*.url'        => 'required_with:selected_videos|string',
            'selected_videos.*.title'      => 'nullable|string|max:500',
            'media_video_url'              => 'nullable|string|max:500',
            'fields'                       => 'nullable|array',
            'items'                        => 'nullable|array',
        ]);

        try {
            $baseInstruction = Setting::where('key', 'ai_prompt_pages')->value('value')
                ?? 'Eres un diseñador UI/UX senior y desarrollador experto en Tailwind CSS y Alpine.js.';

            $siteContext     = $this->buildSiteContextForPrompt();
            $moduleBlueprint = $this->buildSingleModuleBlueprint($validated);

            $promptParts = [
                $baseInstruction,
                $siteContext,
                $moduleBlueprint,
            ];

            $mediaBlock = $this->buildMediaInstructionsBlock($validated);
            if ($mediaBlock !== '') {
                $promptParts[] = $mediaBlock;
            }

            if (!empty($validated['media_video_url'])) {
                $promptParts[] = "VIDEO DE FONDO SELECCIONADO (USA ESTA URL EN <video autoplay muted loop playsinline>):\n" . $validated['media_video_url'];
            }

            $schema = [
                'type'       => 'OBJECT',
                'properties' => [
                    'module_title' => ['type' => 'STRING'],
                    'bg_tone'      => ['type' => 'STRING'], // 'light' o 'dark'
                    'html'         => ['type' => 'STRING'],
                ],
                'required' => ['module_title', 'bg_tone', 'html'],
            ];

            $aiData = $gemini->generate(
                implode("\n\n", array_filter($promptParts)),
                'pages_module',
                $validated['model'],
                $schema
            );

            $htmlContent = (string) (preg_replace('/^\s*```(?:html)?\s*|\s*```\s*$/i', '', trim($aiData['html'] ?? '')) ?? trim($aiData['html'] ?? ''));
            $htmlContent = $this->ensureTurnstileInForms($htmlContent);

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'group'        => $validated['group'],
                    'variant'      => $validated['variant'],
                    'module_title' => $aiData['module_title'] ?? 'Módulo Generado',
                    'bg_tone'      => $aiData['bg_tone'] ?? 'light',
                    'html'         => $htmlContent,
                ],
            ]);

        } catch (AiInsufficientBalanceException $e) {
            return response()->json([
                'status'       => 'error',
                'wallet_empty' => true,
                'wallet_url'   => route('admin.ai-wallet.index'),
                'message'      => $e->getMessage(),
            ], 402);

        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Refina o modifica un módulo HTML existente manteniendo intacto su diseño y estructura
     */
    public function refineModule(Request $request, GeminiService $gemini)
    {
        if (!$gemini->isEnabled()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'La Inteligencia Artificial está desactivada.',
            ], 403);
        }

        @set_time_limit(120);

        $validated = $request->validate([
            'current_html'      => 'required|string',
            'instruction'       => 'required|string|max:4000',
            'model'             => 'required|string',
            'selected_images'   => 'nullable|array',
            'selected_images.*' => 'string',
        ]);

        try {
            $siteContext = $this->buildSiteContextForPrompt();

            $imagesNote = '';
            if (!empty($validated['selected_images'])) {
                $imagesList = implode("\n- ", $validated['selected_images']);
                $imagesNote = "\nIMÁGENES SELECCIONADAS DE LA BIBLIOTECA PARA USAR EN ESTE CAMBIO:\n- {$imagesList}";
            }

            $prompt = <<<EOT
Eres un desarrollador frontend senior experto en Tailwind CSS, Alpine.js 3.x y FontAwesome 6.
El usuario ya tiene este módulo HTML diseñado y LE GUSTA SU DISEÑO Y ESTRUCTURA ACTUAL.
Tu única tarea es aplicar los cambios solicitados respetando intactos el diseño, colores, sombras, espaciados, bordes, tipografías y textos NO mencionados en todo lo demás.

=== CONTEXTO DE REFERENCIA DEL SITIO (NO copies etiquetas <link>, <script> ni <style> en tu salida) ===
{$siteContext}

=== CÓDIGO HTML ACTUAL DEL MÓDULO (BASE OBLIGATORIA) ===
{$validated['current_html']}

=== CAMBIO SOLICITADO POR EL USUARIO ===
{$validated['instruction']}
{$imagesNote}

REGLAS ESTRICTAS:
1. Mantén exactamente la misma estructura visual y clases Tailwind del bloque original, modificando únicamente los íconos, imágenes, textos, precios o elementos que el usuario pidió cambiar.
2. Si el usuario pide eliminar imágenes o tarjetas, quita su contenedor correspondiente y reajusta `grid-cols-*` para evitar huecos vacíos.
3. Si el usuario pide cambiar un ícono por otro, usa clases válidas de FontAwesome 6 (`fa-solid fa-...` / `fa-brands fa-...`).
4. Si el usuario pide usar imágenes en lugar de íconos, reemplaza el contenedor del ícono por una imagen estilizada (`<img src="..." class="w-full h-48 object-cover rounded-2xl mb-5">` o avatar circular acorde al diseño de la tarjeta) con `alt` descriptivo.
5. No inventes URLs de imágenes, enlaces ni teléfonos que no hayan sido proporcionados o que no existan ya en el código base.
6. Conserva toda la interactividad Alpine.js 3.x (`x-data`, `x-show`, `@click`, `x-collapse`, `x-intersect.once`, `x-trap`, `x-mask`) y `style="display: none;"` en elementos inicialmente ocultos.
7. Si el módulo contiene un `<form>`, conserva exactamente su atributo `id`, `@submit.prevent="sendWhatsAppMessage(\$event)"`, el honeypot `<input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">`, los atributos `name="..."` en minúsculas, `:disabled="isSubmitting"` en el botón submit y el widget de Cloudflare Turnstile (`cf-turnstile`).
8. Garantiza alto contraste (WCAG AA) entre texto y fondo según las reglas de contraste activas.
9. Entrega ÚNICAMENTE el fragmento HTML actualizado de la sección (`<section>...</section>`) en el campo `html`. PROHIBIDO incluir `<!DOCTYPE>`, `<html>`, `<head>`, `<body>`, `<header>`, `<nav>`, `<footer>`, `<link>`, `<script>`, `<style>` ni sintaxis Blade (`@if`, `@foreach`, `{{ }}`).
EOT;

            $schema = [
                'type'       => 'OBJECT',
                'properties' => [
                    'html' => ['type' => 'STRING'],
                ],
                'required' => ['html'],
            ];

            $aiData = $gemini->generate(
                $prompt,
                'pages_module_refine',
                $validated['model'],
                $schema
            );

            $htmlContent = (string) (preg_replace('/^\s*```(?:html)?\s*|\s*```\s*$/i', '', trim($aiData['html'] ?? '')) ?? trim($aiData['html'] ?? ''));
            $htmlContent = $this->ensureTurnstileInForms($htmlContent);

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'html' => $htmlContent,
                ],
            ]);

        } catch (AiInsufficientBalanceException $e) {
            return response()->json([
                'status'       => 'error',
                'wallet_empty' => true,
                'wallet_url'   => route('admin.ai-wallet.index'),
                'message'      => $e->getMessage(),
            ], 402);

        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Construye las instrucciones obligatorias de imágenes (con ubicación) y videos de YouTube
     */
    protected function buildMediaInstructionsBlock(array $validated): string
    {
        $blocks = [];

        $imagesMeta = $validated['selected_images_meta'] ?? [];
        if (!empty($imagesMeta)) {
            $lines = [];
            foreach ($imagesMeta as $img) {
                $url = trim((string) ($img['url'] ?? ''));
                if ($url === '') {
                    continue;
                }
                $note = trim((string) ($img['note'] ?? ''));
                $lines[] = "- {$url}" . ($note !== '' ? " (Ubicación / Instrucción obligatoria: {$note})" : '');
            }

            if (!empty($lines)) {
                $blocks[] = "IMÁGENES REALES PROPORCIONADAS (OBLIGATORIO — Usa estas URLs exactas en etiquetas <img> con object-cover respetando la ubicación indicada en cada una; NO inventes URLs externas):\n"
                    . implode("\n", $lines);
            }
        } elseif (!empty($validated['selected_images'])) {
            $lines = array_map(fn ($u) => "- " . trim((string) $u), $validated['selected_images']);
            $blocks[] = "IMÁGENES REALES DE LA BIBLIOTECA A INTEGRAR (OBLIGATORIO — Inserta todas estas URLs exactas en etiquetas <img> con object-cover sin inventar URLs externas):\n"
                . implode("\n", $lines);
        }

        $videos = $validated['selected_videos'] ?? [];
        if (!empty($videos)) {
            $vLines = [];
            foreach ($videos as $vid) {
                $url = trim((string) ($vid['url'] ?? ''));
                if ($url === '') {
                    continue;
                }
                $title = trim((string) ($vid['title'] ?? ''));
                $vLines[] = "- {$url}" . ($title !== '' ? " (Título / Ubicación: {$title})" : '');
            }

            if (!empty($vLines)) {
                $blocks[] = "VIDEOS DE YOUTUBE REALES PARA INCRUSTAR (OBLIGATORIO — Convierte cada enlace al formato https://www.youtube.com/embed/ID_DEL_VIDEO dentro de contenedores responsivos aspect-video rounded-2xl overflow-hidden; colócalos en la sección indicada o en una galería de videos):\n"
                    . implode("\n", $vLines);
            }
        }

        return empty($blocks) ? '' : implode("\n\n", $blocks);
    }

    /**
     * Construye el prompt arquitectónico para UN solo módulo según su grupo, variante y campos
     */
    protected function buildSingleModuleBlueprint(array $data): string
    {
        $group     = $data['group'];
        $variant   = $data['variant'];
        $fields    = $data['fields'] ?? [];
        $items     = $data['items'] ?? [];
        $pageTitle = $data['page_title'] ?? 'Página Web';
        $prevBg    = $data['previous_bg'] ?? null;

        $themeColors      = $this->getThemeColors();
        $bgIsDark         = $this->isHexDark($themeColors['brandBg']);
        $lightSectionHint = $bgIsDark
            ? 'bg-white o bg-slate-50 con títulos text-slate-900 y párrafos text-slate-600'
            : 'bg-white o bg-brandBg con títulos text-brandDark y párrafos text-slate-600';
        $darkSectionHint  = 'bg-brandDark text-white (títulos SIEMPRE en text-white y párrafos en text-slate-300; NUNCA text-brandDark)';

        $bgPref = trim((string) ($fields['bg_preference'] ?? 'auto'));
        if ($bgPref === 'dark') {
            $contrastRule = "FONDO SOLICITADO POR EL USUARIO (OBLIGATORIO): Usa fondo OSCURO ({$darkSectionHint}) y devuelve bg_tone = \"dark\".";
        } elseif ($bgPref === 'light') {
            $contrastRule = "FONDO SOLICITADO POR EL USUARIO (OBLIGATORIO): Usa fondo CLARO ({$lightSectionHint}) y devuelve bg_tone = \"light\".";
        } else {
            $contrastRule = match ($prevBg) {
                'dark'  => "CONTRASTE VISUAL SUGERIDO: El módulo anterior tiene fondo OSCURO. A menos que el usuario pida fondo oscuro, usa fondo CLARO ({$lightSectionHint}) y devuelve bg_tone = \"light\".",
                'light' => "CONTRASTE VISUAL SUGERIDO: El módulo anterior tiene fondo CLARO. Alterna visualmente usando un bloque oscuro elegante ({$darkSectionHint}) y devuelve bg_tone = \"dark\".",
                default => "Define un fondo de alto impacto acorde al tipo de sección: si es oscuro usa {$darkSectionHint} (`bg_tone = \"dark\"`); si es claro usa {$lightSectionHint} (`bg_tone = \"light\"`).",
            };
        }

        $centeredCardsSpec = 'CUADRÍCULA DE TARJETAS CENTRADAS LIMPIAS (ESTILO AGENCIA): Encabezado centrado con H2 grande de alto contraste (text-white si el fondo de la sección es oscuro, o text-brandDark/text-slate-900 si es claro) y subtítulo descriptivo. Debajo, grid responsivo (grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6) con tarjetas blancas (bg-white text-slate-900 rounded-2xl p-8 shadow-sm hover:shadow-xl transition text-center flex flex-col justify-between). Arriba un círculo centrado de color de acento (w-16 h-16 rounded-full bg-brandLight/20 o bg-brandLight text-white mx-auto mb-6 flex items-center justify-center) con el ícono o imagen circular, luego título en bold oscuro, párrafo descriptivo centrado en text-slate-600 y abajo un botón compacto centrado (px-5 py-2.5 bg-brandDark text-white text-xs font-bold rounded-lg hover:bg-brandLight transition).';
        $freeSectionSpec   = 'MÓDULO ABIERTO DISEÑADO A MEDIDA SEGÚN LA EXPLICACIÓN DEL USUARIO: Construye exactamente la sección, componente interactivo Alpine.js, calculadora, galería, comparativa o bloque visual que el usuario describe a continuación, aplicando diseño de agencia con Tailwind CSS, sombras refinadas, tipografía jerarquizada y total responsividad.';

        $variantSpecs = [
            // 1. GRUPO HERO
            'hero_split'            => 'HERO SPLIT (2 COLUMNAS): Sección inicial dividida en 2 columnas (grid-cols-1 lg:grid-cols-12). Izquierda (7 cols): badge superior, titular principal grande (text-4xl md:text-6xl font-black), subtítulo persuasivo, 2 botones CTA y barra de métricas clave. Derecha (5 cols): tarjeta visual flotante con imagen o panel destacado.',
            'hero_slider'           => 'HERO CARRUSEL / SLIDER (ALPINE.JS): Banner de ancho completo con x-data="{ active: 0, slides: [...] }" con 3 diapositivas interactivas, transiciones suaves, controles anterior/siguiente e indicadores inferiores.',
            'hero_video'            => 'HERO CON VIDEO DE FONDO: Contenedor relativo con overflow-hidden, etiqueta <video autoplay muted loop playsinline class="absolute inset-0 w-full h-full object-cover"> con la URL de video indicada, capa overlay degradada (bg-brandDark/80) y contenido tipográfico centrado de alto contraste en blanco.',
            'hero_editorial'        => 'HERO TIPOGRÁFICO / EDITORIAL CENTRADO: Diseño limpio y sofisticado centrado (max-w-4xl mx-auto text-center), etiqueta superior en mayúsculas, titular monumental con palabra resaltada en text-brandLight, párrafo de promesa y botones centrados.',

            // 2. GRUPO TARJETAS GENÉRICAS / SERVICIOS
            'cards_centered_clean'  => $centeredCardsSpec,
            'services_circle_cards' => $centeredCardsSpec,
            'services_grid'         => 'CUADRÍCULA DE TARJETAS MODERNAS ALINEADAS A LA IZQUIERDA: Grid responsivo (3 o 4 columnas) con tarjetas modernas, ícono o fotografía superior según el estilo visual elegido, título, descripción y enlace o botón de acción.',
            'split_feature_block'   => 'BLOQUE GENÉRICO DIVIDIDO 50/50 (IMAGEN + TEXTO + LISTA): Sección de 2 columnas (grid-cols-1 lg:grid-cols-2 gap-12 items-center). Una columna con imagen destacada o composición visual redondeada y la otra con título, explicación detallada, viñetas con checks y botón CTA.',
            'services_tabs'         => 'PESTAÑAS INTERACTIVAS DE CATEGORÍAS / SERVICIOS (ALPINE.JS): Selector por categorías x-data="{ tab: 0 }" con paneles detallados x-show (añade style="display: none;" en paneles inactivos).',

            // 3. GRUPO INFORMATIVO / CORPORATIVO
            'info_cards_duales'     => 'MÓDULO CORPORATIVO EN TARJETAS DUALES: Encabezado de presentación institucional acompañado de tarjetas estructuradas con íconos o imágenes, bordes sutiles, sombras elegantes y jerarquía clara para cada pilar solicitado.',
            'info_editorial_imagen' => 'MÓDULO CORPORATIVO EDITORIAL ASIMÉTRICO: Diseño de 2 columnas combinando narrativa institucional cercana a un lado y composición visual con imagen/insignia de trayectoria al otro.',
            'info_bento_corporativo'=> 'MÓDULO CORPORATIVO BENTO GRID: Cuadrícula moderna asimétrica (col-span-2) combinando bloques claros y bloques en bg-brandDark text-white para destacar identidad, filosofía y cifras clave.',

            // 4. GRUPO PRECIOS Y OFERTAS
            'pricing_columns'       => 'TABLA DE PRECIOS EN COLUMNAS: Tarjetas comerciales lado a lado mostrando nombre del paquete/producto, precio destacado, descripción, lista de beneficios con checks (<i class="fa-solid fa-check text-brandLight"></i>) y botón de acción. Destaca visualmente el plan marcado como popular/recomendado.',
            'pricing_switch'        => 'TABLA DE PRECIOS CON ALTERNADOR (ALPINE.JS): Incluye switch interactivo x-data="{ alt: false }" para alternar modalidades o periodos de pago, con tarjetas comparativas claras y botones de contratación.',
            'pricing_menu_list'     => 'LISTA / CATÁLOGO DE SERVICIOS Y TARIFAS: Diseño elegante tipo menú o catálogo estructurado con filas limpias, nombre del producto/servicio, descripción detallada y precio alineado a la derecha con botón de consulta.',

            // 5. GRUPO PROCESO / PASOS
            'steps_timeline'        => 'RUTA PASO A PASO (TIMELINE): Pasos numerados (01, 02, 03...) conectados visualmente explicando el proceso de principio a fin.',

            // 6. GRUPO INTERACTIVO / CONFIANZA
            'faq_accordion'         => 'ACORDEÓN DE PREGUNTAS FRECUENTES (ALPINE.JS): Lista desplegable con x-data="{ open: 0 }", x-collapse y style="display: none;" en respuestas cerradas.',
            'social_proof'          => 'PRUEBA SOCIAL Y TESTIMONIOS: Tarjetas de reseñas verificadas con estrellas, nombre, cargo y métricas de confianza.',

            // 7. GRUPO CONTACTO / CIERRE
            'contact_crm'           => 'MÓDULO DE CONTACTO INTEGRADO AL CRM: Sección de 2 columnas. Izquierda: invitación directa y los teléfonos, WhatsApps y redes sociales REALES del directorio configurado. Derecha: tarjeta con formulario <form @submit.prevent="sendWhatsAppMessage($event)"> que incluya campo honeypot <input type="text" name="website" class="hidden" autocomplete="off" tabindex="-1">, campos nombre, telefono, email, mensaje, el widget de Turnstile y botón submit.',
            'cta_banner'            => 'BANNER DE CIERRE / LLAMADO A LA ACCIÓN: Franja de alto impacto visual con titular persuasivo y botones directos conectados al WhatsApp o teléfono real del negocio.',

            // 8. MÓDULO ABIERTO / LIBRE A MEDIDA
            'free_custom_section'   => $freeSectionSpec,
            'custom_free_block'     => $freeSectionSpec,
        ];

        $specText = $variantSpecs[$variant] ?? "Sección web moderna variante {$variant}.";

        $heroContextNote = '';
        if ($group === 'hero' && !empty($fields['page_context'])) {
            $heroContextNote = match ($fields['page_context']) {
                'home'     => 'PROPÓSITO DEL HERO: Es para la PÁGINA DE INICIO principal del sitio. Debe transmitir autoridad de marca global, propuesta de valor amplia y navegación clara (altura generosa py-20 lg:py-28).',
                'landing'  => 'PROPÓSITO DEL HERO: Es para una LANDING PAGE DE CONVERSIÓN/VENTA. Enfoque 100% persuasivo hacia una oferta concreta, beneficios inmediatos y llamado a la acción directo.',
                'interior' => 'PROPÓSITO DEL HERO: Es para una PÁGINA INTERIOR (detalle de servicio o sección institucional). Más compacto y elegante (py-12 lg:py-16), con breadcrumb superior.',
                default    => '',
            };
        }

        $visualStyleRule = '';
        if (in_array($group, ['services', 'corporate_info', 'pricing'], true)) {
            $visualStyle     = $fields['visual_style'] ?? 'icons';
            $visualStyleRule = match ($visualStyle) {
                'images' => 'ELEMENTO VISUAL DE LAS TARJETAS (OBLIGATORIO): En lugar de íconos FontAwesome, diseña cada tarjeta con una FOTOGRAFÍA / IMAGEN destacada en la parte superior (`w-full h-48 object-cover rounded-2xl mb-5`) o avatar circular grande (`w-20 h-20 rounded-full object-cover mx-auto mb-5 shadow-md`), usando las URLs de imágenes proporcionadas.',
                'mixed'  => 'ELEMENTO VISUAL DE LAS TARJETAS: Combina fotografía superior en la tarjeta con un badge de ícono FontAwesome flotante.',
                default  => 'ELEMENTO VISUAL DE LAS TARJETAS: Usa íconos de FontAwesome 6 semánticamente acordes al giro del negocio y al título de cada tarjeta dentro de un contenedor circular o redondeado estilizado.',
            };
        }

        // Compatibilidad con claves antiguas y nuevas enviadas por modular-page-builder.blade.php
        $extraInstructions = trim((string) ($fields['extra_instructions'] ?? $fields['extra_notes'] ?? ''));
        $freePrompt        = trim((string) ($fields['free_prompt'] ?? $fields['free_description'] ?? ''));

        $skipKeys = [
            'page_context',
            'visual_style',
            'extra_instructions',
            'extra_notes',
            'free_prompt',
            'free_description',
            'bg_preference',
        ];

        $userInputs = [];
        foreach ($fields as $k => $v) {
            if (in_array($k, $skipKeys, true) || empty($v)) {
                continue;
            }
            if (is_array($v)) {
                $userInputs[] = "- " . strtoupper($k) . ": " . implode(', ', $v);
            } else {
                $userInputs[] = "- " . strtoupper($k) . ": {$v}";
            }
        }

        if (!empty($items)) {
            $userInputs[] = "\nELEMENTOS / TARJETAS EXACTAS PROPORCIONADAS POR EL USUARIO (ÚSALAS TODAS EN ESTE ORDEN):";
            foreach ($items as $idx => $item) {
                if (!is_array($item)) {
                    continue;
                }
                $cleanItem = array_filter($item, fn ($val) => $val !== '' && $val !== null);
                if (!empty($cleanItem)) {
                    $parts = [];
                    foreach ($cleanItem as $ik => $iv) {
                        if ($ik === 'icon' && !empty($iv)) {
                            $parts[] = "ÍCONO OBLIGATORIO: <i class=\"{$iv}\"></i>";
                        } elseif ($ik === 'image' && !empty($iv)) {
                            $parts[] = "IMAGEN OBLIGATORIA DE ESTA TARJETA: {$iv}";
                        } elseif ($ik === 'cta' && !empty($iv)) {
                            $parts[] = "TEXTO DEL BOTÓN: {$iv}";
                        } else {
                            $parts[] = is_bool($iv) ? ($iv ? "[DESTACADO]" : "") : "{$ik}: {$iv}";
                        }
                    }
                    $userInputs[] = ($idx + 1) . ". " . implode(' | ', array_filter($parts));
                }
            }
        }

        $userInputsBlock = !empty($userInputs)
            ? "DATOS ESTRUCTURADOS DEL MÓDULO:\n" . implode("\n", $userInputs)
            : "";

        $freePromptBlock = !empty($freePrompt)
            ? "\n=== EXPLICACIÓN ABIERTA DEL USUARIO DE LO QUE DESEA EN ESTE MÓDULO (OBLIGATORIO) ===\n{$freePrompt}\n"
            : "";

        $extraNotesBlock = !empty($extraInstructions)
            ? "\n=== INDICACIONES ADICIONALES Y DETALLES EXTRA DEL USUARIO PARA ESTE MÓDULO (PRIORIDAD ALTA) ===\nCumple estrictamente estas indicaciones adicionales sobre el diseño, comportamiento o contenido:\n{$extraInstructions}\n"
            : "";

        return <<<EOT
TAREA: GENERAR ÚNICAMENTE UN MÓDULO / SECCIÓN HTML (<section>...</section>) PARA INSERTAR EN LA PÁGINA "{$pageTitle}".
ARQUITECTURA DEL MÓDULO SOLICITADO:
{$specText}
{$heroContextNote}
{$visualStyleRule}

{$contrastRule}

{$userInputsBlock}
{$freePromptBlock}
{$extraNotesBlock}

REGLAS TÉCNICAS ESTRICTAS:
1. Devuelve ÚNICAMENTE el código HTML de esta única sección (<section class="...">...</section>) en el campo `html`.
2. PROHIBIDO incluir <!DOCTYPE>, <html>, <head>, <body>, <header>, <nav>, <footer>, etiquetas <link>/<script>/<style> ni sintaxis Blade (@if, {{ }}).
3. Plugins de Alpine.js YA cargados en el núcleo (NO agregues <script> CDN): puedes usar `x-intersect.once` (nunca ocultes el Hero inicial con `opacity-0`), `x-collapse`, `x-trap` / `x-trap.noscroll` y `x-mask` (evita máscara rígida de 10 dígitos en `name="telefono"` si hay prefijos internacionales).
4. Si el usuario pidió un formulario en este módulo, usa `<form @submit.prevent="sendWhatsAppMessage(\$event)">` e incluye `<input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">` y `:disabled="isSubmitting"` en el botón submit.
5. Usa contenedores max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 y espaciado profesional (py-16 md:py-24).
6. En cualquier elemento Alpine.js con x-show que inicie oculto, agrega style="display: none;".
7. Respeta rigurosamente las REGLAS ESTRICTAS DE CONTRASTE Y LEGIBILIDAD del sitio y usa los datos reales de contacto/redes si aplica.
EOT;
    }

    /**
     * Construye las instrucciones estructurales exactas para Páginas completas
     */
    protected function buildPagesBlueprint(array $data): string
    {
        $blocks           = $data['blocks'] ?? [];
        $blockDefinitions = [
            'hero_split'        => 'HERO SPLIT (2 COLUMNAS): Sección inicial de alto impacto con badge superior, H1 grande, subtítulo persuasivo, 2 botones CTA y métricas clave a la izquierda; tarjeta visual destacada o imagen a la derecha.',
            'hero_slider'       => 'HERO FULL-WIDTH CON SLIDER (ALPINE.JS): Banner de ancho completo con fondo oscuro/degradado y carrusel interactivo x-data="{ activeSlide: 0, slides: [...] }" con 3 diapositivas, botones anterior/siguiente e indicadores.',
            'promo_countdown'   => 'BANNER DE URGENCIA / OFERTA CON CONTADOR (ALPINE.JS): Franja promocional de alto impacto con cuenta regresiva dinámica en Alpine.js (días, horas, minutos, segundos) y botón CTA directo.',
            'funnel_quiz'       => 'EMBUDO GUIADO / DIAGNÓSTICO INTERACTIVO (ALPINE.JS): Componente x-data de 2 o 3 pasos donde el visitante selecciona su necesidad o perfil, recibe una recomendación personalizada y al hacer clic rellena automáticamente el formulario de contacto.',
            'roi_calculator'    => 'SIMULADOR / CALCULADORA INTERACTIVA (ALPINE.JS): Deslizadores (<input type="range">) y selectores en x-data para que el cliente estime ahorro, inversión, mensualidades o cotización instantánea en tiempo real.',
            'tabs_services'     => 'PESTAÑAS DE SERVICIOS O CATEGORÍAS (ALPINE.JS): Navegación horizontal o lateral interactiva con x-data="{ tab: \'tab1\' }" y paneles x-show con style="display: none;" para explorar cada línea sin recargar.',
            'faq_accordion'     => 'ACORDEÓN DE PREGUNTAS FRECUENTES / TEMARIO (ALPINE.JS): Lista desplegable limpia con x-data="{ open: 1 }" y style="display: none;" para resolver objeciones de venta o requisitos.',
            'comparison_switch' => 'TARJETAS COMPARATIVAS CON SWITCH (ALPINE.JS): Alternador interactivo x-data="{ alt: false }" entre dos modalidades, planes o esquemas con insignias y listas con checks (<i class="fa-solid fa-check"></i>).',
            'filter_gallery'    => 'GALERÍA / PORTAFOLIO CON FILTROS (ALPINE.JS): Cuadrícula de proyectos, productos o casos de éxito con botones de filtro por categoría usando x-data="{ filter: \'all\' }".',
            'services_grid'     => 'CUADRÍCULA DE BENEFICIOS / SERVICIOS: Grid responsivo (3 o 4 columnas) con tarjetas modernas, íconos FontAwesome en contenedor redondeado, descripción clara y micro-enlace de acción.',
            'bento_grid'        => 'BENTO GRID ASIMÉTRICO: Cuadrícula moderna estilo Bento con tarjetas de distintos tamaños (col-span-2, row-span-2) combinando bloques claros y oscuros para destacar ventajas clave.',
            'steps_timeline'    => 'RUTA PASO A PASO (TIMELINE / PROCESO): Bloques numerados (01, 02, 03...) conectados visualmente explicando el flujo de trabajo de principio a fin.',
            'pricing_table'     => 'TABLA / TARJETAS DE PRECIOS Y PAQUETES: Diseño comercial de columnas de precios claras, destacando el paquete recomendado, con lista de características incluidas y botón de contratación.',
            'vs_table'          => 'TABLA COMPARATIVA "NOSOTROS VS. TRADICIONAL": Tabla estructurada comparando nuestras ventajas frente a alternativas tradicionales con íconos de check verde y equis roja.',
            'social_proof'      => 'PRUEBA SOCIAL (TESTIMONIOS Y AUTORIDAD): Sección con reseñas de clientes verificados (estrellas, nombre, cargo) y métricas de confianza.',
            'team_credentials'  => 'EQUIPO / LIDERAZGO Y CERTIFICACIONES: Cuadrícula profesional de especialistas o líderes con avatar/foto, especialidad, credenciales/cédulas y sellos de respaldo.',
            'contact_crm'       => 'BLOQUE DE CONTACTO INTEGRADO AL CRM: Sección dividida con datos de atención directa a la izquierda y formulario a la derecha usando <form @submit.prevent="sendWhatsAppMessage($event)"> con campo honeypot oculto <input type="text" name="website" class="hidden" autocomplete="off" tabindex="-1"> y campos: nombre, telefono, email y mensaje.',
        ];

        $selectedInstructions = [];
        foreach ($blocks as $blockKey) {
            if (isset($blockDefinitions[$blockKey])) {
                $selectedInstructions[] = "- " . $blockDefinitions[$blockKey];
            }
        }

        $customDataNotes = [];

        $services = array_filter($data['services_list'] ?? [], fn ($s) => !empty(trim($s['name'] ?? '')));
        if (!empty($services)) {
            $lines = ["SERVICIOS / ELEMENTOS ESPECÍFICOS A MOSTRAR (USA EXACTAMENTE ESTOS):"];
            foreach ($services as $i => $srv) {
                $desc    = !empty($srv['desc']) ? " — Detalle: {$srv['desc']}" : "";
                $lines[] = ($i + 1) . ". {$srv['name']}{$desc}";
            }
            $customDataNotes[] = implode("\n", $lines);
        }

        $steps = array_filter($data['steps_list'] ?? [], fn ($s) => !empty(trim($s['title'] ?? '')));
        if (!empty($steps)) {
            $lines = ["PASOS EXACTOS PARA LA RUTA / PROCESO (RESPETA ESTE ORDEN):"];
            foreach ($steps as $i => $st) {
                $num     = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
                $desc    = !empty($st['desc']) ? " — Descripción: {$st['desc']}" : "";
                $lines[] = "Paso {$num}: {$st['title']}{$desc}";
            }
            $customDataNotes[] = implode("\n", $lines);
        }

        $pricing = array_filter($data['pricing_list'] ?? [], fn ($p) => !empty(trim($p['name'] ?? '')));
        if (!empty($pricing)) {
            $lines = ["PRODUCTOS / PLANES Y PRECIOS EXACTOS PARA LA TABLA DE PRECIOS:"];
            foreach ($pricing as $plan) {
                $price   = $plan['price'] ?? 'Consultar';
                $desc    = $plan['desc'] ?? '';
                $lines[] = "- Plan/Producto: {$plan['name']} | Precio: {$price} | Incluye/Descripción: {$desc}";
            }
            $customDataNotes[] = implode("\n", $lines);
        }

        $faqs = array_filter($data['faqs_list'] ?? [], fn ($f) => !empty(trim($f['q'] ?? '')));
        if (!empty($faqs)) {
            $lines = ["PREGUNTAS FRECUENTES EXACTAS A INCLUIR EN EL ACORDEÓN:"];
            foreach ($faqs as $f) {
                $ans     = !empty($f['a']) ? " (Respuesta sugerida: {$f['a']})" : " (Redacta una respuesta clara y profesional)";
                $lines[] = "- Pregunta: {$f['q']}{$ans}";
            }
            $customDataNotes[] = implode("\n", $lines);
        }

        $team = array_filter($data['team_list'] ?? [], fn ($m) => !empty(trim($m['name'] ?? '')));
        if (!empty($team)) {
            $lines = ["MIEMBROS DEL EQUIPO / ESPECIALISTAS A MOSTRAR:"];
            foreach ($team as $m) {
                $role    = !empty($m['role']) ? " | Cargo/Especialidad: {$m['role']}" : "";
                $lines[] = "- {$m['name']}{$role}";
            }
            $customDataNotes[] = implode("\n", $lines);
        }

        $sectionsBlock = !empty($selectedInstructions)
            ? "ENSAMBLA ÚNICAMENTE LAS SIGUIENTES SECCIONES EN ESTE ORDEN EXACTO:\n" . implode("\n", $selectedInstructions)
            : "Diseña una página web moderna completa combinando Hero, Beneficios, Proceso paso a paso y Cierre de conversión.";

        $customBlock = !empty($customDataNotes)
            ? "\n\nDATOS OBLIGATORIOS DEL USUARIO PARA RELLENAR LAS SECCIONES:\n" . implode("\n\n", $customDataNotes)
            : "";

        return <<<EOT
INSTRUCCIÓN DE DISEÑO UI Y CONTENIDO (OBLIGATORIO):
Genera el título principal (title) y el código HTML completo de la página (content) usando Tailwind CSS, Alpine.js 3.x e íconos FontAwesome 6 (<i class="fa-solid fa-..."></i>).
PROHIBIDO incluir etiquetas <html>, <head>, <body>, <header>, <nav>, <footer> o sintaxis Blade (@if, {{ }}).
En elementos con x-show que inicien ocultos añade style="display: none;".
Usa contenedores amplios (max-w-7xl mx-auto px-4 sm:px-6 lg:px-8), espaciado generoso (py-16 md:py-24) y alterna fondos claros con bloques de contraste oscuro.
CONTRASTE OBLIGATORIO EN TODAS LAS SECCIONES: Sobre fondos oscuros usa SIEMPRE títulos en `text-white` y párrafos en `text-slate-300`; reserva `text-brandDark` y `text-slate-700` únicamente para fondos claros (`bg-white`, `bg-slate-50`).

{$sectionsBlock}{$customBlock}
EOT;
    }

    /**
     * Construye las instrucciones editoriales para entradas de Blog
     */
    protected function buildPostsBlueprint(array $data): string
    {
        $style  = $data['post_style'] ?? 'guia_practica';
        $extras = $data['post_extras'] ?? [];

        $styleInstruction = match ($style) {
            'comparativa'        => 'Enfoque de comparativa detallada con tabla o tarjetas de pros/contras y recomendación final.',
            'caso_exito'         => 'Enfoque narrativo de caso de estudio: reto inicial, solución aplicada paso a paso y resultados medibles.',
            'noticias_tendencia' => 'Enfoque analítico de tendencias actuales, impacto en el sector y recomendaciones accionables.',
            default              => 'Enfoque de guía práctica paso a paso, didáctica, escaneable y orientada a resolver dudas reales.',
        };

        $extrasInstructions = [];
        if (in_array('summary_box', $extras, true)) {
            $extrasInstructions[] = "- Incluye al inicio del artículo un recuadro destacado de 'Puntos Clave / Resumen Ejecutivo' con viñetas (envuelto en `not-prose`).";
        }
        if (in_array('faq_section', $extras, true)) {
            $extrasInstructions[] = "- Incluye al final una sección de Preguntas Frecuentes (FAQ) con acordeón interactivo en Alpine.js (`x-data`, `x-collapse`, `style=\"display: none;\"`) envuelta en `not-prose`.";
        }
        if (in_array('cta_banner', $extras, true)) {
            $extrasInstructions[] = "- Incluye al cierre del artículo un banner elegante de Llamado a la Acción (CTA) con la clase `not-prose` en su contenedor principal invitando al lector a contactar o solicitar asesoría.";
        }

        $extrasText = !empty($extrasInstructions)
            ? "\nELEMENTOS ADICIONALES SOLICITADOS:\n" . implode("\n", $extrasInstructions)
            : "";

        return <<<EOT
INSTRUCCIÓN DE CONTENIDO EDITORIAL PARA BLOG:
Genera el título atractivo optimizado para SEO (title), un extracto persuasivo de 2 líneas (excerpt) y el cuerpo completo del artículo en HTML limpio con Tailwind CSS (content), sin etiquetas <html>, <head> ni <body>.
ESTILO EDITORIAL: {$styleInstruction}
Estructura el artículo con encabezados H2 y H3 bien jerarquizados, párrafos ligeros, listas con viñetas o numeradas y tipografía legible.{$extrasText}
EOT;
    }

    /**
     * Construye el contexto obligatorio de Marca (con detección automática de contraste), Contacto y Turnstile desde Settings
     */
    protected function buildSiteContextForPrompt(): string
    {
        $settings = Setting::whereIn('key', [
            'site_name',
            'tailwind_config_script',
            'contact_directory_json',
            'turnstile_widget_code',
            'tailwind_theme_json',
        ])->pluck('value', 'key');

        $context = [];

        if (!empty($settings['tailwind_config_script'])) {
            $colors      = $this->getThemeColors();
            $darkIsDark  = $this->isHexDark($colors['brandDark']);
            $lightIsDark = $this->isHexDark($colors['brandLight']);
            $bgIsDark    = $this->isHexDark($colors['brandBg']);
            $grayIsDark  = $this->isHexDark($colors['brandGray']);

            $textOnBrandDark  = $darkIsDark
                ? 'text-white en títulos y text-slate-300 (o text-white/80) en párrafos'
                : 'text-slate-900 en títulos y text-slate-700 en párrafos';
            $textOnBrandBg    = $bgIsDark
                ? 'text-white en títulos y text-slate-300 en párrafos (PROHIBIDO usar text-brandDark o text-gray-900 sobre bg-brandBg porque ambos son oscuros)'
                : 'text-brandDark (o text-slate-900) en títulos y text-brandGray (o text-slate-600) en párrafos';
            $textOnBrandLight = $lightIsDark ? 'text-white' : 'text-slate-950';
            $grayWarning      = $grayIsDark
                ? 'PROHIBIDO usar text-brandGray sobre fondos oscuros (bg-brandDark, bg-slate-900, bg-slate-950, bg-zinc-950' . ($bgIsDark ? ' o bg-brandBg' : '') . '); en fondos oscuros usa text-slate-300 o text-white/80.'
                : 'PROHIBIDO usar text-brandGray sobre fondos blancos/claros si queda muy pálido; en fondos claros usa text-slate-600 o text-slate-700.';

            $fontHint  = '';
            $themeJson = !empty($settings['tailwind_theme_json'])
                ? json_decode((string) $settings['tailwind_theme_json'], true)
                : null;
            if (is_array($themeJson)) {
                $bodyFont    = trim((string) ($themeJson['font'] ?? ''));
                $headingFont = trim((string) ($themeJson['heading_font'] ?? ''));
                if ($headingFont !== '' && strcasecmp($headingFont, $bodyFont) !== 0) {
                    $fontHint = "TIPOGRAFÍAS ACTIVAS: Encabezados H1–H6 / `.font-heading` usan \"{$headingFont}\" automáticamente; texto de cuerpo usa \"{$bodyFont}\" (`font-sans`). Si un `<h4>–<h6>` pequeño (badge o etiqueta) debe mantener la fuente de lectura, agrégale `font-sans`.\n";
                }
            }

            $context[] = "=== CONFIGURACIÓN DE ESTILO TAILWIND ACTIVA EN EL SITIO (solo referencia; NO copies <link> ni <script> en tu salida) ===\n"
                . $settings['tailwind_config_script'] . "\n"
                . $fontHint
                . "REGLAS ESTRICTAS DE CONTRASTE Y LEGIBILIDAD (OBLIGATORIO — NUNCA VIOLAR):\n"
                . "1. PROHIBIDO poner texto oscuro sobre fondo oscuro (NUNCA combines `bg-brandDark`, `bg-slate-900`, `bg-slate-950`, `bg-zinc-950` o `bg-black` con `text-brandDark`, `text-gray-900` o `text-slate-900`).\n"
                . "2. PROHIBIDO poner texto claro sobre fondo claro (NUNCA combines `bg-white` o `bg-slate-50` con `text-white` o `text-slate-200`).\n"
                . "3. Sobre `bg-brandDark` ({$colors['brandDark']}): usa siempre {$textOnBrandDark}.\n"
                . "4. Sobre `bg-brandBg` ({$colors['brandBg']}): usa siempre {$textOnBrandBg}.\n"
                . "5. Sobre botones/badges `bg-brandLight` ({$colors['brandLight']}): usa siempre `{$textOnBrandLight}`.\n"
                . "6. {$grayWarning}\n"
                . "7. En encabezados H1, H2, H3 y botones declara SIEMPRE explícitamente la clase de color con alto contraste (ratio mínimo 4.5:1) respecto al fondo directo de su contenedor.";
        }

        if (!empty($settings['contact_directory_json'])) {
            $dir          = json_decode($settings['contact_directory_json'], true);
            $contactLines = [];

            if (is_array($dir) && !empty($dir['phones'])) {
                foreach ($dir['phones'] as $p) {
                    if (empty($p['number'])) {
                        continue;
                    }
                    $label    = trim((string) ($p['label'] ?? 'Principal')) ?: 'Principal';
                    $cleanNum = preg_replace('/[^0-9]/', '', (string) $p['number']);
                    $flags    = [];
                    if (!empty($p['is_whatsapp'])) {
                        $flags[] = "WhatsApp activo (enlace: https://wa.me/{$cleanNum})";
                    }
                    if (!empty($p['is_call'])) {
                        $flags[] = "Llamada directa (enlace: tel:+{$cleanNum})";
                    }
                    $contactLines[] = "- Teléfono ({$label}): {$p['number']} [" . implode(' | ', $flags) . "]";
                }
            }

            if (is_array($dir) && !empty($dir['socials'])) {
                foreach ($dir['socials'] as $s) {
                    if (empty($s['url'])) {
                        continue;
                    }
                    $network        = trim((string) ($s['network'] ?? 'Red Social')) ?: 'Red Social';
                    $contactLines[] = "- Red Social {$network}: {$s['url']}";
                }
            }

            if (!empty($contactLines)) {
                $context[] = "=== DATOS REALES DE CONTACTO Y REDES SOCIALES DEL NEGOCIO ===\n"
                    . implode("\n", $contactLines) . "\n"
                    . "REGLA DE CONTACTO: Si el bloque incluye botones de WhatsApp, llamadas, ubicación o redes sociales, DEBES usar estos números y URLs reales (nunca inventes teléfonos ni uses `#`).";
            }
        }

        $turnstileHtml = $this->getTurnstileSnippet();
        if (!empty($turnstileHtml)) {
            $context[] = "=== SEGURIDAD EN FORMULARIOS (CLOUDFLARE TURNSTILE) ===\n"
                . "REGLA OBLIGATORIA PARA FORMULARIOS: Si el HTML contiene una etiqueta `<form>`, DEBES incluir exactamente este bloque antes del botón `<button type=\"submit\">`:\n"
                . $turnstileHtml;
        }

        return implode("\n\n", $context);
    }

    /**
     * Obtiene los colores HEX activos del tema desde Settings
     */
    protected function getThemeColors(): array
    {
        $defaults = [
            'brandDark'  => '#1A0B5E',
            'brandLight' => '#9484F7',
            'brandGray'  => '#606060',
            'brandBg'    => '#FBFBFE',
        ];

        $json = Setting::where('key', 'tailwind_theme_json')->value('value');
        if (!empty($json)) {
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                return array_merge($defaults, array_intersect_key($decoded, $defaults));
            }
        }

        $script = (string) Setting::where('key', 'tailwind_config_script')->value('value');
        foreach (array_keys($defaults) as $key) {
            if (preg_match("/{$key}\s*:\s*['\"](#[0-9a-fA-F]{3,6})['\"]/i", $script, $m)) {
                $defaults[$key] = $m[1];
            }
        }

        return $defaults;
    }

    /**
     * Determina por luminancia percibida (YIQ) si un color HEX es oscuro
     */
    protected function isHexDark(string $hex): bool
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return false;
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
        return $yiq < 140;
    }

    /**
     * Obtiene el snippet de Turnstile desde Settings, config o .env
     */
    protected function getTurnstileSnippet(): string
    {
        $turnstileHtml = trim((string) Setting::where('key', 'turnstile_widget_code')->value('value'));
        if (empty($turnstileHtml)) {
            $siteKey = config('services.turnstile.site_key') ?: env('TURNSTILE_SITE_KEY');
            if (!empty($siteKey)) {
                $turnstileHtml = '<div class="cf-turnstile my-4" data-sitekey="' . e($siteKey) . '"></div>';
            }
        }
        return $turnstileHtml;
    }

    /**
     * Respaldo automático: inyecta Turnstile dentro de cualquier <form> si la IA lo omitió
     */
    protected function ensureTurnstileInForms(string $html): string
    {
        $turnstileHtml = $this->getTurnstileSnippet();
        if (!empty($turnstileHtml) && str_contains($html, '<form') && !str_contains($html, 'cf-turnstile')) {
            $html = preg_replace(
                '/(<button[^>]*type=["\']submit["\'][^>]*>)/i',
                $turnstileHtml . "\n    $1",
                $html,
                1
            ) ?? $html;
        }
        return $html;
    }

    /**
     * Genera metadatos SEO (meta_title, meta_description, meta_keywords, slug y excerpt opcional para Blog)
     * y opcionalmente Imagen OG (16:9) y Favicon específico (1:1) según el contenido real o explicación libre.
     */
    public function generateSeo(Request $request, GeminiService $gemini)
    {
        if (!$gemini->isEnabled()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'La Inteligencia Artificial está desactivada o falta configurar la API Key.',
            ], 403);
        }

        @set_time_limit(180);

        $validated = $request->validate([
            'page_type'          => 'required|in:home,service,contact,about,pricing,catalog,landing,guide,legal,custom,blog_post,blog_guide,blog_comparativa,blog_caso_exito,blog_noticias',
            'page_title'         => 'nullable|string|max:255',
            'page_slug'          => 'nullable|string|max:255',
            'content_text'       => 'nullable|string|max:16000',
            'free_description'   => 'nullable|string|max:2000',
            'extra_notes'        => 'nullable|string|max:1000',
            'og_style_note'      => 'nullable|string|max:500',
            'favicon_style_note' => 'nullable|string|max:500',
            'model'              => 'required|string',
            'generate_meta'      => 'boolean',
            'generate_excerpt'   => 'boolean',
            'generate_og_image'  => 'boolean',
            'generate_favicon'   => 'boolean',
            'is_edit'            => 'boolean',
        ]);

        $genMeta    = $request->boolean('generate_meta');
        $genExcerpt = $request->boolean('generate_excerpt');
        $genOg      = $request->boolean('generate_og_image');
        $genFavicon = $request->boolean('generate_favicon');

        if (!$genMeta && !$genExcerpt && !$genOg && !$genFavicon) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Selecciona al menos una opción (Metadatos SEO, Excerpt, Imagen OG o Favicon).',
            ], 422);
        }

        $contentText = trim((string) ($validated['content_text'] ?? ''));
        $freeDesc    = trim((string) ($validated['free_description'] ?? ''));
        $pageTitle   = trim((string) ($validated['page_title'] ?? ''));

        if ($contentText === '' && $freeDesc === '' && $pageTitle === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Escribe al menos el título o una explicación libre para generar la configuración SEO.',
            ], 422);
        }

        $settings = Setting::whereIn('key', ['site_name', 'site_description'])
            ->pluck('value', 'key');
        $siteName = trim((string) ($settings['site_name'] ?? config('app.name')));
        $siteDesc = trim((string) ($settings['site_description'] ?? ''));
        $colors   = $this->getThemeColors();

        $typeGuides = [
            'home'             => 'Página de Inicio (Home): posiciona la propuesta de valor global, marca principal, giro y ciudad/cobertura si aplica.',
            'service'          => 'Página de Servicio: enfoca título y descripción en el servicio concreto, beneficio principal y llamado a cotizar/agendar.',
            'contact'          => 'Página de Contacto: resalta atención rápida, canales (WhatsApp/llamada/correo), horarios o cobertura y facilidad para cotizar.',
            'about'            => 'Página Nosotros / Corporativa: destaca trayectoria, confianza, diferenciadores, misión y respaldo de la marca.',
            'pricing'          => 'Página de Planes / Precios: comunica transparencia, paquetes disponibles, qué incluyen y llamado a comparar o cotizar.',
            'catalog'          => 'Vitrina / Catálogo: resalta variedad de productos/categorías y facilidad de pedido o cotización.',
            'landing'          => 'Landing Page de Campaña / Ads: alta relevancia comercial, beneficio inmediato, prueba social y CTA claro orientado a conversión.',
            'guide'            => 'Página Guía / Informativa: resuelve la intención de búsqueda principal con claridad y autoridad.',
            'legal'            => 'Página Legal (Aviso de Privacidad / Términos): título y descripción claros, sobrios y fieles a la marca (sin exageraciones comerciales).',
            'custom'           => 'Página Personalizada: alinea metadatos y visuales con el objetivo principal descrito.',
            'blog_post'        => 'Artículo de Blog: responde la intención de búsqueda informativa o comercial del lector con claridad, palabra clave al inicio del título y gancho natural para aumentar clics.',
            'blog_guide'       => 'Guía Práctica / Tutorial de Blog: promete pasos claros, solución accionable y valor práctico directo en el título y descripción.',
            'blog_comparativa' => 'Comparativa de Blog: usa términos de evaluación (vs., diferencias, cuál elegir, pros y contras) orientados a decisión.',
            'blog_caso_exito'  => 'Caso de Estudio / Éxito de Blog: resalta el reto resuelto, enfoque aplicado y tipo de resultado descrito (sin inventar cifras).',
            'blog_noticias'    => 'Artículo de Tendencias / Novedades: comunica relevancia actual, impacto y qué debe saber el lector.',
        ];
        $pageTypeGuide = $typeGuides[$validated['page_type']] ?? $typeGuides['custom'];

        $contextBlocks   = [];
        $contextBlocks[] = "MARCA / SITIO: {$siteName}" . ($siteDesc !== '' ? " — {$siteDesc}" : '');
        $contextBlocks[] = "COLORES DE MARCA (para prompts visuales): brandDark={$colors['brandDark']}, brandLight={$colors['brandLight']}, brandBg={$colors['brandBg']}.";
        $contextBlocks[] = "TIPO DE CONTENIDO: {$pageTypeGuide}";

        if ($pageTitle !== '') {
            $contextBlocks[] = "TÍTULO ACTUAL EN EDITOR: {$pageTitle}";
        }
        if (!empty($validated['page_slug'])) {
            $contextBlocks[] = "SLUG ACTUAL: {$validated['page_slug']}";
        }
        if ($contentText !== '') {
            $contextBlocks[] = "=== CONTENIDO REAL EXTRAÍDO ===\n{$contentText}";
        }
        if ($freeDesc !== '') {
            $contextBlocks[] = "=== EXPLICACIÓN LIBRE / CONTEXTO DEL USUARIO ===\n{$freeDesc}";
        }
        if (!empty($validated['extra_notes'])) {
            $contextBlocks[] = "=== NOTAS ADICIONALES (PALABRA CLAVE, AUDIENCIA, CIUDAD, TONO) ===\n{$validated['extra_notes']}";
        }

        try {
            $result     = [];
            $properties = [];
            $required   = [];
            $tasks      = [];

            if ($genMeta) {
                $tasks[] = <<<EOT
METADATOS SEO (en español, fieles al contenido real, sin inventar precios ni métricas que no estén en el texto):
- `meta_title`: 50 a 60 caracteres, incluye la palabra clave principal al inicio y el nombre de la marca ({$siteName}) si cabe con naturalidad.
- `meta_description`: 135 a 155 caracteres, persuasiva, con propuesta de valor y un llamado a la acción claro.
- `meta_keywords`: 5 a 8 frases clave relevantes separadas por coma, en minúsculas y sin repetir en exceso.
- `slug`: URL amigable en minúsculas con guiones, corta y descriptiva (sin acentos ni caracteres especiales).
EOT;
                $properties['meta_title']       = ['type' => 'STRING'];
                $properties['meta_description'] = ['type' => 'STRING'];
                $properties['meta_keywords']    = ['type' => 'STRING'];
                $properties['slug']             = ['type' => 'STRING'];
                array_push($required, 'meta_title', 'meta_description', 'meta_keywords', 'slug');
            }

            if ($genExcerpt) {
                $tasks[] = "- `excerpt`: redacta en español un resumen editorial atractivo de 2 líneas (140 a 190 caracteres) para la tarjeta del listado del blog, distinto a la meta descripción si conviene y sin HTML ni emojis.";
                $properties['excerpt'] = ['type' => 'STRING'];
                $required[] = 'excerpt';
            }

            if ($genOg) {
                $ogExtra = !empty($validated['og_style_note']) ? " Indicación visual del usuario: {$validated['og_style_note']}" : '';
                $tasks[] = "- `og_image_prompt`: escribe en INGLÉS un prompt fotográfico o editorial detallado (formato horizontal 16:9 / 1200x630 para portada/redes sociales) usando la paleta ({$colors['brandDark']} y {$colors['brandLight']}), composición limpia y SIN texto incrustado ni logotipos inventados.{$ogExtra}";
                $properties['og_image_prompt'] = ['type' => 'STRING'];
                $required[] = 'og_image_prompt';
            }

            if ($genFavicon) {
                $favExtra = !empty($validated['favicon_style_note']) ? " Indicación visual del usuario: {$validated['favicon_style_note']}" : '';
                $tasks[] = "- `favicon_prompt`: escribe en INGLÉS un prompt para un ícono/emblema minimalista cuadrado (1:1), de alto contraste, reconocible a 32x32 px, estilo vector plano moderno con colores ({$colors['brandDark']} y {$colors['brandLight']}) sobre fondo sólido limpio y SIN palabras ni texto pequeño.{$favExtra}";
                $properties['favicon_prompt'] = ['type' => 'STRING'];
                $required[] = 'favicon_prompt';
            }

            $prompt = "Actúa como un Especialista Senior en SEO Técnico y Director de Arte Digital.\n"
                . "Genera únicamente el objeto JSON solicitado con base en la información proporcionada.\n\n"
                . implode("\n\n", $contextBlocks)
                . "\n\n=== TAREAS SOLICITADAS ===\n"
                . implode("\n", $tasks);

            $schema = [
                'type'       => 'OBJECT',
                'properties' => $properties,
                'required'   => array_values(array_unique($required)),
            ];

            $isBlog    = str_starts_with($validated['page_type'], 'blog_');
            $seoModule = $isBlog ? 'posts_seo' : 'pages_seo';
            $imgModule = $isBlog ? 'posts_seo_og' : 'pages_seo_og';

            $aiData = $gemini->generate($prompt, $seoModule, $validated['model'], $schema);
            $result = array_merge($result, $aiData);

            $topicLabel = $pageTitle !== '' ? $pageTitle : ($siteName !== '' ? $siteName : 'contenido');

            // Imagen OG opcional (16:9)
            if ($genOg && !empty($result['og_image_prompt'])) {
                try {
                    $result['og_image_url'] = $gemini->generateImage(
                        $result['og_image_prompt'],
                        $topicLabel . '-og',
                        $imgModule,
                        '16:9'
                    );
                } catch (AiInsufficientBalanceException $imgBalEx) {
                    if (!$genMeta && !$genExcerpt && !$genFavicon) {
                        throw $imgBalEx;
                    }
                    $result['og_image_warning'] = $imgBalEx->getMessage();
                } catch (Exception $imgEx) {
                    $result['og_image_warning'] = 'No se pudo generar la imagen: ' . $imgEx->getMessage();
                }
            }

            // Favicon específico opcional (1:1)
            if ($genFavicon && !empty($result['favicon_prompt'])) {
                try {
                    $result['favicon_url'] = $gemini->generateImage(
                        $result['favicon_prompt'],
                        $topicLabel . '-favicon',
                        'pages_seo_favicon',
                        '1:1'
                    );
                } catch (AiInsufficientBalanceException $favBalEx) {
                    if (!$genMeta && !$genExcerpt && empty($result['og_image_url'])) {
                        throw $favBalEx;
                    }
                    $result['favicon_warning'] = $favBalEx->getMessage();
                } catch (Exception $favEx) {
                    $result['favicon_warning'] = 'No se pudo generar el Favicon: ' . $favEx->getMessage();
                }
            }

            return response()->json([
                'status' => 'success',
                'data'   => $result,
            ]);

        } catch (AiInsufficientBalanceException $e) {
            return response()->json([
                'status'       => 'error',
                'wallet_empty' => true,
                'wallet_url'   => route('admin.ai-wallet.index'),
                'message'      => $e->getMessage(),
            ], 402);

        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}