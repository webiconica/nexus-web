<?php

namespace App\Providers;

use App\Models\MenuItem;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

use App\Services\ModuleManager;
use Illuminate\Support\Facades\Blade;

use App\Services\AiWalletService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (is_dir(base_path('public_html'))) {
            $this->app->usePublicPath(base_path('public_html'));
        }
    }

    public function boot(): void
    {
        Blade::if('module', function (string $moduleKey) {
            return ModuleManager::isEnabled($moduleKey);
        });
        
        // Dentro de boot():
        View::composer('layouts.app', function ($view) {
            $tenant = TenantContext::current();
            $view->with('aiStatusBar', $tenant ? AiWalletService::getStatusBarSummary($tenant) : null);
        });

        View::composer('*', function ($view) {
            $tenantId = TenantContext::id();

            if ($tenantId === null) {
                $view->with('globalSettings', []);
                $view->with('headerMenu', []);
                $view->with('footerMenu', []);
                return;
            }
            
            $globalSettings = [];

            if (Schema::hasTable('settings')) {
                $globalSettings = Cache::remember("global_settings_tenant_{$tenantId}", 60 * 60 * 24, function () {
                    return Setting::pluck('value', 'key')->toArray();
                });
                $view->with('globalSettings', $globalSettings);
            }

            $previewSuffix = request()->route('tenantSlug') ? '_preview' : '';

            $headerMenu = Cache::remember("header_menu_tree_tenant_{$tenantId}{$previewSuffix}", 60 * 60 * 24, function () {
                if (Schema::hasTable('menu_items')) {
                    return MenuItem::getTree('header');
                }

                return [
                    ['title' => 'Inicio', 'url' => '/', 'target' => '_self', 'is_button' => false, 'children' => []],
                    ['title' => 'Nosotros', 'url' => '/quienes-somos', 'target' => '_self', 'is_button' => false, 'children' => []],
                    ['title' => 'Servicios', 'url' => '/#servicios', 'target' => '_self', 'is_button' => false, 'children' => []],
                    ['title' => 'Blog', 'url' => '/blog', 'target' => '_self', 'is_button' => false, 'children' => []],
                    ['title' => 'Contacto', 'url' => '/#contacto', 'target' => '_self', 'is_button' => false, 'children' => []],
                ];
            });

            $footerMenu = Cache::remember("footer_menu_tree_tenant_{$tenantId}{$previewSuffix}", 60 * 60 * 24, function () {
                if (Schema::hasTable('menu_items')) {
                    return MenuItem::getTree('footer');
                }

                return [];
            });

            $view->with('headerMenu', $headerMenu);
            $view->with('footerMenu', $footerMenu);

            // Módulos dinámicos para Header / Footer (siempre cacheados como arreglos puros para Laravel 13)
            $isAdminOrApi = request()->is('admin/*') || request()->is('api/*');
            $subbarMode = $globalSettings['header_subbar_mode'] ?? 'none';
            $showFooterStoreCats = ($globalSettings['footer_show_product_categories'] ?? '0') === '1';
            $showFooterPosts = ($globalSettings['footer_show_recent_posts'] ?? '0') === '1';

            $navStoreCategories = collect();
            if (!$isAdminOrApi && ($subbarMode === 'products' || $showFooterStoreCats)
                && class_exists(ProductCategory::class) && Schema::hasTable('product_categories')) {
                $rawStoreCats = Cache::remember("nav_store_categories_tenant_{$tenantId}", 300, function () {
                    return ProductCategory::where('is_active', true)
                        ->whereNull('parent_id')
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->take(10)
                        ->get(['id', 'name', 'slug'])
                        ->map(fn ($c) => [
                            'id'   => $c->id,
                            'name' => $c->name,
                            'slug' => $c->slug,
                        ])
                        ->all();
                });

                $navStoreCategories = collect(is_array($rawStoreCats) ? $rawStoreCats : [])
                    ->map(fn ($c) => (object) $c);
            }

            $navBlogCategories = collect();
            if (!$isAdminOrApi && $subbarMode === 'blog'
                && class_exists(PostCategory::class) && Schema::hasTable('post_categories')) {
                $rawBlogCats = Cache::remember("nav_blog_categories_tenant_{$tenantId}", 300, function () {
                    return PostCategory::where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->take(10)
                        ->get(['id', 'name', 'slug'])
                        ->map(fn ($c) => [
                            'id'   => $c->id,
                            'name' => $c->name,
                            'slug' => $c->slug,
                        ])
                        ->all();
                });

                $navBlogCategories = collect(is_array($rawBlogCats) ? $rawBlogCats : [])
                    ->map(fn ($c) => (object) $c);
            }

            $footerRecentPosts = collect();
            if (!$isAdminOrApi && $showFooterPosts
                && class_exists(Post::class) && Schema::hasTable('posts')) {
                $rawRecentPosts = Cache::remember("footer_recent_posts_tenant_{$tenantId}", 300, function () {
                    return Post::where('is_published', true)
                        ->where(function ($q) {
                            $q->whereNull('published_at')
                              ->orWhere('published_at', '<=', now());
                        })
                        ->latest('published_at')
                        ->take(3)
                        ->get(['id', 'title', 'slug', 'published_at', 'created_at'])
                        ->map(fn ($p) => [
                            'id'         => $p->id,
                            'title'      => $p->title,
                            'slug'       => $p->slug,
                            'date_label' => ($p->published_at ?? $p->created_at)?->format('d M Y') ?? '',
                        ])
                        ->all();
                });

                $footerRecentPosts = collect(is_array($rawRecentPosts) ? $rawRecentPosts : [])
                    ->map(fn ($p) => (object) $p);
            }

            $view->with('navStoreCategories', $navStoreCategories);
            $view->with('navBlogCategories', $navBlogCategories);
            $view->with('footerRecentPosts', $footerRecentPosts);
        });
    }
}