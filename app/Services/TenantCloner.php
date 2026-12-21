<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class TenantCloner
{
    /**
     * Claves de settings que nunca se copian entre sitios (llaves privadas o scripts de otro dominio).
     */
    protected const EXCLUDED_SETTINGS = [
        'gemini_api_key',
        'turnstile_widget_code',
        'head_scripts',
        'body_start_scripts',
        'body_end_scripts',
        'ai_budget_mxn',
        'ai_usd_to_mxn',
    ];

    /**
     * Claves de settings que guardan rutas de archivos dentro del disco public.
     */
    protected const FILE_SETTINGS = [
        'header_logo',
        'footer_logo',
        'favicon',
    ];

    /**
     * Clona selectivamente un sitio origen hacia un tenant destino recién creado.
     *
     * @param  array{
     *     settings?: bool,
     *     menus?: bool,
     *     pages?: bool,
     *     catalog?: bool,
     *     blog?: bool,
     *     media?: bool,
     *     replace_brand_name?: bool
     * }  $options
     */
    public static function clone(
        Tenant $source,
        Tenant $target,
        array $options = [],
        ?string $contactEmail = null
    ): void {
        $opts = array_merge([ 'settings'           => true, 'menus'              => true, 'pages'              => true, 'catalog'            => false, 'blog'               => false, 'media'              => true, 'replace_brand_name' => true, ],$options);

        // Si se clonan páginas, catálogo o blog, conviene copiar la biblioteca para que no se rompan imágenes
        $copyMedia = (bool)$opts['media'];

        $previousTenant = TenantContext::current();
        TenantContext::set($target);

        try {
            // 1. Copia física de archivos de la biblioteca (tenants/{source}/media -> tenants/{target}/media)
            if ($copyMedia) {
                self::cloneMediaDirectory($source->id,$target->id);
            }

            // 2. Configuración global (colores, fuentes, layout, header, footer, logos, prompts IA)
            if (!empty($opts['settings']) && Schema::hasTable('settings')) {
                self::cloneSettings($source,$target, $contactEmail, (bool)$opts['replace_brand_name']);
            } else {
                TenantProvisioner::provision($target,$contactEmail ?? '');
            }

            // 3. Menús (Header y Footer con soporte completo de submenús)
            if (!empty($opts['menus']) && Schema::hasTable('menu_items')) {
                self::cloneMenus($source->id,$target->id);
            }

            // 4. Páginas (incluyendo 'inicio' y páginas internas)
            if (!empty($opts['pages']) && Schema::hasTable('pages')) {
                self::clonePages($source->id, $target->id,$copyMedia);
            } elseif (!$target->crm_only_mode && Schema::hasTable('pages')) {
                Page::withoutGlobalScope('tenant')->firstOrCreate(
                    ['tenant_id' => $target->id, 'slug' => 'inicio'],
                    [
                        'title'            => 'Inicio',
                        'content'          => null,
                        'meta_title'       => "Inicio | {$target->name}",
                        'meta_description' => "Bienvenido al sitio web oficial de {$target->name}.",
                    ]
                );
            }

            // 5. Catálogo (categorías jerárquicas + productos + fichas técnicas)
            if (!empty($opts['catalog']) && class_exists(Product::class) && Schema::hasTable('products')) {
                self::cloneCatalog($source->id, $target->id,$copyMedia);
            }

            // 6. Blog (categorías + artículos)
            if (!empty($opts['blog']) && class_exists(Post::class) && Schema::hasTable('posts')) {
                self::cloneBlog($source->id, $target->id,$copyMedia);
            }

            self::clearTargetCaches($target->id);
        } finally {
            TenantContext::set($previousTenant);
        }
    }

    protected static function cloneSettings(
        Tenant $source,
        Tenant $target,
        ?string $contactEmail,
        bool $replaceBrandName
    ): void {
        $sourceSettings = Setting::withoutGlobalScope('tenant')
            ->where('tenant_id', $source->id)
            ->get();

        $oldSiteName = (string) ($sourceSettings->firstWhere('key', 'site_name')?->value ?? $source->name);$disk = Storage::disk('public');

        foreach ($sourceSettings as$setting) {
            if (in_array($setting->key, self::EXCLUDED_SETTINGS, true)) {
                continue;
            }

            $value =$setting->value;

            // Copiar físicamente logotipos y favicon al directorio del nuevo tenant
            if (in_array($setting->key, self::FILE_SETTINGS, true) && !empty($value)) {
                $value = self::copyPublicFile($disk, (string) $value, "tenants/{$target->id}/settings");
            }

            // Ajustar identidad básica al nuevo nombre del sitio
            if ($setting->key === 'site_name') {
                $value =$target->name;
            } elseif ($setting->key === 'contact_email' && !empty($contactEmail) && empty($value)) {
                $value =$contactEmail;
            } elseif (
                $replaceBrandName
                && $oldSiteName !== ''
                && in_array($setting->key, ['site_description', 'chatbot_name', 'chatbot_welcome', 'chatbot_context', 'footer_copyright'], true)
                && is_string($value)
            ) {
                $value = str_ireplace($oldSiteName, $target->name,$value);
            }

            Setting::withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $target->id, 'key' =>$setting->key],
                ['value' => $value ?? '', 'type' => $setting->type ?? 'text']
            );
        }

        // Garantizar que site_name exista siempre
        Setting::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $target->id, 'key' => 'site_name'],
            ['value' => $target->name, 'type' => 'text']
        );
    }

    protected static function cloneMenus(int $sourceId, int$targetId): void
    {
        $sourceItems = MenuItem::withoutGlobalScope('tenant')
            ->where('tenant_id', $sourceId)
            ->orderBy('location')
            ->orderBy('sort_order')
            ->get();

        if ($sourceItems->isEmpty()) {
            return;
        }

        // Limpiar menú previo del destino si hubiera
        MenuItem::withoutGlobalScope('tenant')->where('tenant_id', $targetId)->delete();

        $idMap = [];

        // Pasada 1: crear todos los ítems como raíz para mapear old_id -> new_id
        foreach ($sourceItems as$item) {
            $clone =$item->replicate(['tenant_id', 'parent_id']);
            $clone->tenant_id =$targetId;
            $clone->parent_id = null;
            $clone->saveQuietly();$idMap[$item->id] =$clone->id;
        }

        // Pasada 2: restaurar jerarquía de submenús
        foreach ($sourceItems as$item) {
            if ($item->parent_id && isset($idMap[$item->id], $idMap[$item->parent_id])) {
                MenuItem::withoutGlobalScope('tenant')
                    ->where('id', $idMap[$item->id])
                    ->update(['parent_id' => $idMap[$item->parent_id]]);
            }
        }
    }

    protected static function clonePages(int $sourceId, int $targetId, bool$rewriteUrls): void
    {
        $pages = Page::withoutGlobalScope('tenant')
            ->where('tenant_id', $sourceId)
            ->get();

        foreach ($pages as$page) {
            $clone =$page->replicate(['tenant_id']);
            $clone->tenant_id =$targetId;

            if ($rewriteUrls && !empty($clone->content)) {
                $clone->content = self::rewriteTenantAssetUrls((string)$clone->content, $sourceId,$targetId);
            }

            $clone->saveQuietly();
        }
    }

    protected static function cloneCatalog(int $sourceId, int $targetId, bool$rewriteUrls): void
    {
        $categoryMap = [];

        if (class_exists(ProductCategory::class) && Schema::hasTable('product_categories')) {
            $categories = ProductCategory::withoutGlobalScope('tenant')
                ->where('tenant_id', $sourceId)
                ->orderBy('sort_order')
                ->get();

            // Pasada 1: crear categorías sin parent_id
            foreach ($categories as$cat) {
                $clone =$cat->replicate(['tenant_id', 'parent_id']);
                $clone->tenant_id =$targetId;
                $clone->parent_id = null;
                if ($rewriteUrls && !empty($clone->image)) {
                    $clone->image = self::rewriteTenantAssetUrls((string)$clone->image, $sourceId,$targetId);
                }
                $clone->saveQuietly();$categoryMap[$cat->id] =$clone->id;
            }

            // Pasada 2: restaurar subcategorías en cualquier nivel
            foreach ($categories as$cat) {
                if ($cat->parent_id && isset($categoryMap[$cat->id], $categoryMap[$cat->parent_id])) {
                    ProductCategory::withoutGlobalScope('tenant')
                        ->where('id', $categoryMap[$cat->id])
                        ->update(['parent_id' => $categoryMap[$cat->parent_id]]);
                }
            }
        }

        $disk = Storage::disk('public');$products = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $sourceId)
            ->get();

        foreach ($products as$product) {
            $clone =$product->replicate(['tenant_id', 'category_id']);
            $clone->tenant_id =$targetId;
            $clone->category_id =$product->category_id ? ($categoryMap[$product->category_id] ?? null) : null;

            if ($rewriteUrls) {
                if (!empty($clone->image)) {
                    $clone->image = self::rewriteTenantAssetUrls((string)$clone->image, $sourceId,$targetId);
                }
                if (!empty($clone->description)) {
                    $clone->description = self::rewriteTenantAssetUrls((string)$clone->description, $sourceId,$targetId);
                }
                if (is_array($clone->gallery)) {$clone->gallery = array_map(
                        fn ($url) => is_string($url) ? self::rewriteTenantAssetUrls($url, $sourceId,$targetId) : $url,$clone->gallery
                    );
                }
            }

            if (!empty($product->datasheet_path)) {
                $clone->datasheet_path = self::copyPublicFile($disk,
                    (string) $product->datasheet_path,
                    "tenants/{$targetId}/datasheets"
                );
            }

            $clone->saveQuietly();
        }
    }

    protected static function cloneBlog(int $sourceId, int $targetId, bool$rewriteUrls): void
    {
        $categoryMap = [];

        if (class_exists(PostCategory::class) && Schema::hasTable('post_categories')) {
            $categories = PostCategory::withoutGlobalScope('tenant')
                ->where('tenant_id', $sourceId)
                ->orderBy('sort_order')
                ->get();

            foreach ($categories as$cat) {
                $clone =$cat->replicate(['tenant_id']);
                $clone->tenant_id =$targetId;
                $clone->saveQuietly();$categoryMap[$cat->id] =$clone->id;
            }
        }

        $hasCategoryCol = Schema::hasColumn('posts', 'post_category_id');$posts = Post::withoutGlobalScope('tenant')
            ->where('tenant_id', $sourceId)
            ->get();

        foreach ($posts as$post) {
            $clone =$post->replicate(['tenant_id']);
            $clone->tenant_id =$targetId;

            if ($hasCategoryCol) {
                $clone->post_category_id =$post->post_category_id ? ($categoryMap[$post->post_category_id] ?? null) : null;
            }

            if ($rewriteUrls) {
                if (!empty($clone->featured_image)) {
                    $clone->featured_image = self::rewriteTenantAssetUrls((string)$clone->featured_image, $sourceId,$targetId);
                }
                if (!empty($clone->content)) {
                    $clone->content = self::rewriteTenantAssetUrls((string)$clone->content, $sourceId,$targetId);
                }
            }

            $clone->saveQuietly();
        }
    }

    protected static function cloneMediaDirectory(int $sourceId, int$targetId): void
    {
        $disk = Storage::disk('public');
        $sourceDir = "tenants/{$sourceId}/media";
        $targetDir = "tenants/{$targetId}/media";

        if (!$disk->exists($sourceDir)) {
            return;
        }

        $disk->makeDirectory($targetDir);

        foreach ($disk->files($sourceDir) as $file) {$targetPath = $targetDir . '/' . basename($file);
            if (!$disk->exists($targetPath)) {$disk->copy($file,$targetPath);
            }
        }
    }

    protected static function copyPublicFile($disk, string $sourcePath, string$targetDir): string
    {
        if (!$disk->exists($sourcePath)) {
            return $sourcePath;
        }

        $disk->makeDirectory($targetDir);$targetPath = $targetDir . '/' . basename($sourcePath);

        if (!$disk->exists($targetPath)) {$disk->copy($sourcePath,$targetPath);
        }

        return $targetPath;
    }

    protected static function rewriteTenantAssetUrls(string $content, int $sourceId, int$targetId): string
    {
        return str_replace(
            [
                "tenants/{$sourceId}/media/",
                "tenants/{$sourceId}/settings/",
                "tenants/{$sourceId}/datasheets/",
            ],
            [
                "tenants/{$targetId}/media/",
                "tenants/{$targetId}/settings/",
                "tenants/{$targetId}/datasheets/",
            ],
            $content
        );
    }

    protected static function clearTargetCaches(int $tenantId): void
    {
        Cache::forget("global_settings_tenant_{$tenantId}");
        Cache::forget("nav_store_categories_tenant_{$tenantId}");
        Cache::forget("nav_blog_categories_tenant_{$tenantId}");
        Cache::forget("footer_recent_posts_tenant_{$tenantId}");
        Cache::forget("chatbot_catalog_tenant_{$tenantId}");

        if (class_exists(MenuItem::class) && method_exists(MenuItem::class, 'clearCache')) {
            MenuItem::clearCache($tenantId);
        } else {
            Cache::forget("header_menu_tree_tenant_{$tenantId}");
            Cache::forget("header_menu_tree_tenant_{$tenantId}_preview");
            Cache::forget("footer_menu_tree_tenant_{$tenantId}");
            Cache::forget("footer_menu_tree_tenant_{$tenantId}_preview");
        }
    }
}