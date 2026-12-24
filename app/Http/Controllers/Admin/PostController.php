<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        $posts = Post::with('category')
            ->latest('created_at')
            ->paginate(15);

        return view('admin.posts.index', compact('posts'));
    }

    public function create(): View
    {
        $categories = PostCategory::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.posts.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = TenantContext::id();

        if (!$request->filled('slug') &&$request->filled('title')) {
            $request->merge(['slug' => Str::slug((string)$request->input('title'))]);
        }

        $validated =$request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => [
                'required',
                'string',
                'max:255',
                Rule::unique('posts', 'slug')->where('tenant_id', $tenantId),
            ],
            'post_category_id' => [
                'nullable',
                Rule::exists('post_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'excerpt'          => 'nullable|string',
            'content'          => 'required|string',
            'featured_image'   => 'nullable|string|max:500',
            'published_at'     => 'nullable|date',
            'is_published'     => 'nullable|boolean',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords'    => 'nullable|string|max:500',
            'og_image_path'    => 'nullable|string|max:500',
        ]);

        $validated['slug'] = Str::slug($validated['slug']);

        $publishedAt =$request->filled('published_at')
            ? Carbon::parse($request->input('published_at'))
            : null;
        $wantsPublished =$request->boolean('is_published');

        if ($publishedAt && $publishedAt->isFuture()) {$validated['is_published'] = false;
            $validated['published_at'] =$publishedAt;
        } elseif ($wantsPublished) {$validated['is_published'] = true;
            $validated['published_at'] =$publishedAt ?? now();
        } else {
            $validated['is_published'] = false;
            $validated['published_at'] =$publishedAt;
        }

        Post::create($validated);

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Artículo creado correctamente.');
    }

    public function edit(Post $post): View
    {
        $categories = PostCategory::orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.posts.edit', compact('post', 'categories'));
    }

    public function update(Request $request, Post$post): RedirectResponse
    {
        $tenantId = TenantContext::id();

        if (!$request->filled('slug') &&$request->filled('title')) {
            $request->merge(['slug' => Str::slug((string)$request->input('title'))]);
        }

        $validated =$request->validate([
            'title'            => 'required|string|max:255',
            'slug'             => [
                'required',
                'string',
                'max:255',
                Rule::unique('posts', 'slug')
                    ->where('tenant_id', $tenantId)
                    ->ignore($post->id),
            ],
            'post_category_id' => [
                'nullable',
                Rule::exists('post_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'excerpt'          => 'nullable|string',
            'content'          => 'required|string',
            'featured_image'   => 'nullable|string|max:500',
            'published_at'     => 'nullable|date',
            'is_published'     => 'nullable|boolean',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords'    => 'nullable|string|max:500',
            'og_image_path'    => 'nullable|string|max:500',
        ]);

        $validated['slug'] = Str::slug($validated['slug']);

        $publishedAt =$request->filled('published_at')
            ? Carbon::parse($request->input('published_at'))
            : null;
        $wantsPublished =$request->boolean('is_published');

        if ($publishedAt && $publishedAt->isFuture()) {$validated['is_published'] = false;
            $validated['published_at'] =$publishedAt;
        } elseif ($wantsPublished) {$validated['is_published'] = true;
            $validated['published_at'] = $publishedAt ?? ($post->published_at ?? now());
        } else {
            $validated['is_published'] = false;
            $validated['published_at'] =$publishedAt;
        }

        $post->update($validated);

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Artículo actualizado correctamente.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'Artículo eliminado correctamente.');
    }

    /**
     * Genera metadatos SEO (meta_title, meta_description, meta_keywords, slug, y excerpt opcional para Blog)
     * y opcionalmente Imagen OG (16:9) y Favicon específico (1:1) según contenido real o explicación libre.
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

        $contextBlocks = [];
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

            $aiData = $gemini->generate($prompt, 'pages_seo', $validated['model'], $schema);
            $result = array_merge($result, $aiData);

            $topicLabel = $pageTitle !== '' ? $pageTitle : ($siteName !== '' ? $siteName : 'contenido');
            $imgModule  = str_starts_with($validated['page_type'], 'blog_') ? 'posts_seo_og' : 'pages_seo_og';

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