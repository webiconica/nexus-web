<?php

namespace App\Console\Commands;

use App\Exceptions\AiInsufficientBalanceException;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Tenant;
use App\Services\GeminiService;
use App\Services\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GenerateAiBlogDrafts extends Command
{
    protected $signature = 'blog:generate-ai-drafts
                            {--tenant= : ID opcional de un tenant específico}
                            {--ideate : Fuerza el modo autónomo de ideación aunque la cola esté vacía o desactivada}';

    protected $description = 'Genera borradores automáticos de blog con Gemini, clasifica su categoría e idea temas cuando la cola está vacía.';

    public function handle(GeminiService $gemini): int
    {
        $query = Tenant::where('is_active', true);

        if ($this->option('tenant')) {
            $query->where('id', (int) $this->option('tenant'));
        }

        $tenants = $query->get();
        $created = 0;

        $hasMetaTitle = Schema::hasColumn('posts', 'meta_title');
        $hasMetaDescription = Schema::hasColumn('posts', 'meta_description');

        foreach ($tenants as $tenant) {
            TenantContext::set($tenant);

            $settings = Setting::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->whereIn('key', [
                    'site_name',
                    'site_description',
                    'ai_enabled',
                    'ai_prompt_posts',
                    'tailwind_config_script',
                    'contact_directory_json',
                    'blog_auto_drafts_enabled',
                    'blog_auto_ideate_enabled',
                    'blog_auto_topics',
                    'blog_auto_model',
                    'ai_default_model',
                ])
                ->pluck('value', 'key');

            $aiEnabled = ($settings['ai_enabled'] ?? '0') === '1';
            $autoEnabled = ($settings['blog_auto_drafts_enabled'] ?? '0') === '1';
            $ideateEnabled = ($settings['blog_auto_ideate_enabled'] ?? '0') === '1' || (bool) $this->option('ideate');

            if (!$aiEnabled) {
                continue;
            }

            if (!$autoEnabled && !$this->option('tenant')) {
                continue;
            }

            // 1. Cargar categorías activas del tenant (lista cerrada para evitar inventos)
            $categories = PostCategory::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'description']);

            // 2. Determinar si usamos cola manual o modo autónomo
            $rawTopics = (string) ($settings['blog_auto_topics'] ?? '');
            $topics = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawTopics))));

            $fromQueue = false;
            $nextTopic = null;
            $forcedCategoryId = null;

            if (!empty($topics) && !$this->option('ideate')) {
                $fromQueue = true;
                $line = array_shift($topics);

                // Soporta formato opcional: "Tema del artículo | nombre-o-slug-categoria"
                if (str_contains($line, '|')) {
                    [$topicPart, $catHint] = array_map('trim', explode('|', $line, 2));
                    $nextTopic = $topicPart;
                    $forcedCategoryId = $this->resolveCategoryHint($catHint, $categories);
                } else {
                    $nextTopic = $line;
                }
            } elseif (!$ideateEnabled) {
                continue;
            }

            // 3. Contexto del negocio, catálogo y títulos recientes (evita duplicados)
            $siteName = $settings['site_name'] ?? $tenant->name;
            $siteDescription = $settings['site_description'] ?? '';
            $recentTitles = Post::latest('created_at')->take(20)->pluck('title')->all();
            $productsContext = $this->buildCatalogContext();
            $brandContext = $this->buildBrandContext($settings);

            $basePrompt = $settings['ai_prompt_posts']
                ?? 'Eres un redactor experto en SEO en español. Escribe contenido estructurado en HTML limpio con clases de Tailwind CSS.';

            $model = $settings['blog_auto_model']
                ?? ($settings['ai_default_model'] ?? 'gemini-2.5-flash');

            $promptParts = [
                $basePrompt,
                "SITIO WEB: {$siteName}" . ($siteDescription ? "\nDESCRIPCIÓN DEL NEGOCIO: {$siteDescription}" : ''),
            ];

            if ($brandContext !== '') {
                $promptParts[] = $brandContext;
            }

            if ($productsContext !== '') {
                $promptParts[] = $productsContext;
            }

            if (!empty($recentTitles)) {
                $promptParts[] = "ARTÍCULOS YA EXISTENTES EN ESTE BLOG (PROHIBIDO REPETIR ESTOS TEMAS O TÍTULOS):\n- "
                    . implode("\n- ", $recentTitles);
            }

            if ($nextTopic) {
                $promptParts[] = "TEMA A DESARROLLAR: {$nextTopic}";
            } else {
                $promptParts[] = <<<EOT
MODO IDEACIÓN AUTÓNOMA:
No hay un tema asignado manualmente. Analiza la descripción del negocio, sus productos/servicios y las categorías del blog, y elige UN tema nuevo de alto valor SEO y comercial que NO repita ninguno de los artículos ya existentes.
EOT;
            }

            $properties = [
                'title'            => ['type' => 'STRING'],
                'excerpt'          => ['type' => 'STRING'],
                'content'          => ['type' => 'STRING'],
                'meta_title'       => ['type' => 'STRING'],
                'meta_description' => ['type' => 'STRING'],
            ];
            $required = ['title', 'excerpt', 'content', 'meta_title', 'meta_description'];

            // 4. Clasificación automática de categoría si no viene forzada en la cola
            if ($forcedCategoryId === null && $categories->isNotEmpty()) {
                $catLines = $categories->map(function ($c) {
                    $desc = $c->description ? " — {$c->description}" : '';
                    return "- ID {$c->id}: {$c->name}{$desc}";
                })->implode("\n");

                $promptParts[] = <<<EOT
CLASIFICACIÓN DE CATEGORÍA (OBLIGATORIO):
Selecciona la categoría más adecuada para este artículo EXCLUSIVAMENTE de la siguiente lista y devuelve su ID numérico exacto en `post_category_id` (o `0` si ninguna encaja):
{$catLines}
EOT;

                $properties['post_category_id'] = ['type' => 'INTEGER'];
                $required[] = 'post_category_id';
            }

            $promptParts[] = <<<EOT
INSTRUCCIONES DE SALIDA:
1. Genera un título atractivo y optimizado para SEO (`title`).
2. Genera un resumen breve de 1-2 líneas (`excerpt`).
3. Genera el cuerpo completo del artículo (`content`) en HTML limpio con Tailwind CSS (encabezados H2/H3, listas y un banner CTA de cierre con la clase `not-prose`), sin etiquetas <html>, <head>, <body>, <header> ni <footer>.
4. Genera `meta_title` (máx. 60 caracteres) y `meta_description` (máx. 155 caracteres).
EOT;

            $schema = [
                'type'       => 'OBJECT',
                'properties' => $properties,
                'required'   => $required,
            ];

            try {
                $data = $gemini->generate(implode("\n\n", $promptParts), 'blog', $model, $schema, 0.6);

                // Validar categoría final contra las categorías reales del tenant
                $finalCategoryId = $forcedCategoryId;
                if ($finalCategoryId === null && isset($data['post_category_id'])) {
                    $validIds = $categories->pluck('id')->all();
                    $candidateId = (int) $data['post_category_id'];
                    $finalCategoryId = in_array($candidateId, $validIds, true) ? $candidateId : null;
                }

                $baseSlug = Str::slug($data['title'] ?? ($nextTopic ?? 'articulo')) ?: 'articulo';
                $slug = $baseSlug;
                $suffix = 1;

                while (Post::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->where('slug', $slug)
                    ->exists()) {
                    $slug = "{$baseSlug}-{$suffix}";
                    $suffix++;
                }

                $postPayload = [
                    'tenant_id'        => $tenant->id,
                    'post_category_id' => $finalCategoryId,
                    'title'            => $data['title'],
                    'slug'             => $slug,
                    'excerpt'          => $data['excerpt'],
                    'content'          => $data['content'],
                    'is_published'     => false,
                    'ai_generated'     => true,
                ];

                if ($hasMetaTitle) {
                    $postPayload['meta_title'] = $data['meta_title'] ?? $data['title'];
                }
                if ($hasMetaDescription) {
                    $postPayload['meta_description'] = $data['meta_description'] ?? $data['excerpt'];
                }

                Post::create($postPayload);

                // Quitar el tema ya procesado solo si vino de la cola manual
                if ($fromQueue) {
                    Setting::updateOrCreate(
                        ['tenant_id' => $tenant->id, 'key' => 'blog_auto_topics'],
                        ['value' => implode("\n", $topics)]
                    );
                }

                $catName = $finalCategoryId
                    ? ($categories->firstWhere('id', $finalCategoryId)?->name ?? "ID {$finalCategoryId}")
                    : 'Sin categoría';

                $created++;
                $this->info("Borrador IA creado para {$tenant->name}: \"{$data['title']}\" [Categoría: {$catName}]");
            } catch (AiInsufficientBalanceException $e) {
                $this->warn("Tenant {$tenant->id} ({$tenant->name}) omitido por saldo IA insuficiente.");
            } catch (\Throwable $e) {
                Log::error("Error en blog:generate-ai-drafts (Tenant {$tenant->id}): " . $e->getMessage());
                $this->error("Error en Tenant {$tenant->id}: {$e->getMessage()}");
            }
        }

        $this->info("Total de borradores generados: {$created}");

        return self::SUCCESS;
    }

    protected function resolveCategoryHint(string $hint, $categories): ?int
    {
        if ($hint === '' || $categories->isEmpty()) {
            return null;
        }

        $needleSlug = Str::slug($hint);
        $needleLower = Str::lower($hint);

        $match = $categories->first(function ($cat) use ($needleSlug, $needleLower) {
            return $cat->slug === $needleSlug || Str::lower($cat->name) === $needleLower;
        });

        return $match?->id;
    }

    protected function buildCatalogContext(): string
    {
        if (!class_exists(Product::class) || !Schema::hasTable('products')) {
            return '';
        }

        $products = Product::where('is_active', true)
            ->orderByDesc('is_featured')
            ->latest('id')
            ->take(12)
            ->get(['name', 'short_description']);

        if ($products->isEmpty()) {
            return '';
        }

        $lines = $products->map(function ($p) {
            $short = $p->short_description ? " — " . Str::limit($p->short_description, 100) : '';
            return "- {$p->name}{$short}";
        })->implode("\n");

        return "PRODUCTOS / SERVICIOS DEL CATÁLOGO DEL NEGOCIO (Úsalos como referencia para alinear el contenido):\n{$lines}";
    }

    protected function buildBrandContext($settings): string
    {
        $parts = [];

        if (!empty($settings['tailwind_config_script'])) {
            $parts[] = "CONFIGURACIÓN TAILWIND ACTIVA:\n"
                . $settings['tailwind_config_script']
                . "\nUsa las clases corporativas (`bg-brandDark`, `text-brandDark`, `bg-brandLight`, `text-brandLight`, `bg-brandBg`) y envuelve cajas destacadas o CTAs con la clase `not-prose`.";
        }

        if (!empty($settings['contact_directory_json'])) {
            $dir = json_decode((string) $settings['contact_directory_json'], true);
            $lines = [];
            foreach ($dir['phones'] ?? [] as $p) {
                if (empty($p['number'])) {
                    continue;
                }
                $clean = preg_replace('/[^0-9]/', '', $p['number']);
                $wa = !empty($p['is_whatsapp']) ? " | WhatsApp: https://wa.me/{$clean}" : '';
                $lines[] = "- {$p['label']}: {$p['number']}{$wa}";
            }
            if (!empty($lines)) {
                $parts[] = "CONTACTO REAL PARA EL CTA DE CIERRE:\n" . implode("\n", $lines);
            }
        }

        return implode("\n\n", $parts);
    }
}