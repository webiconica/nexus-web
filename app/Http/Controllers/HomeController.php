<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $settings = Schema::hasTable('settings')
            ? Setting::whereIn('key', ['site_layout', 'home_show_custom_hero'])->pluck('value', 'key')
            : collect();

        $layout = $settings['site_layout'] ?? 'general';
        if (!in_array($layout, ['general', 'store', 'blog'], true)) {
            $layout = 'general';
        }

        $showCustomHero = ($settings['home_show_custom_hero'] ?? '0') === '1';

        $previewSlug = $request->route('tenantSlug')
            ?? ($request->is('s/*') ? $request->segment(2) : null);

        $basePrefix     = $previewSlug ? "/s/{$previewSlug}" : '';
        $catalogBaseUrl = $basePrefix . '/catalogo';
        $blogBaseUrl    = $basePrefix . '/blog';

        // 1. LAYOUT: TIENDA EN LÍNEA
        if ($layout === 'store') {
            $categories = class_exists(ProductCategory::class) && Schema::hasTable('product_categories')
                ? ProductCategory::where('is_active', true)
                    ->whereNull('parent_id')
                    ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->take(8)
                    ->get()
                : collect();

            $featuredProducts = class_exists(Product::class) && Schema::hasTable('products')
                ? Product::with('category')
                    ->where('is_active', true)
                    ->where('is_featured', true)
                    ->latest('id')
                    ->take(8)
                    ->get()
                : collect();

            $latestProducts = class_exists(Product::class) && Schema::hasTable('products')
                ? Product::with('category')
                    ->where('is_active', true)
                    ->when($featuredProducts->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $featuredProducts->pluck('id')))
                    ->latest('id')
                    ->take(8)
                    ->get()
                : collect();

            $customHeroPage = ($showCustomHero && Schema::hasTable('pages'))
                ? Page::where('slug', 'inicio')->first()
                : null;

            return view('home.store', compact(
                'categories',
                'featuredProducts',
                'latestProducts',
                'customHeroPage',
                'catalogBaseUrl',
                'blogBaseUrl'
            ));
        }

        // 2. LAYOUT: BLOG / REVISTA
        if ($layout === 'blog') {
            $categories = class_exists(PostCategory::class) && Schema::hasTable('post_categories')
                ? PostCategory::where('is_active', true)
                    ->withCount(['posts' => function ($q) {
                        $q->where('is_published', true)
                          ->where(function ($sub) {
                              $sub->whereNull('published_at')
                                  ->orWhere('published_at', '<=', now());
                          });
                    }])
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get()
                : collect();

            $posts = class_exists(Post::class) && Schema::hasTable('posts')
                ? Post::with('category')
                    ->where('is_published', true)
                    ->where(function ($q) {
                        $q->whereNull('published_at')
                          ->orWhere('published_at', '<=', now());
                    })
                    ->latest('published_at')
                    ->latest('id')
                    ->paginate(10)
                    ->withQueryString()
                : collect();

            $customHeroPage = ($showCustomHero && Schema::hasTable('pages'))
                ? Page::where('slug', 'inicio')->first()
                : null;

            return view('home.blog', compact(
                'posts',
                'categories',
                'customHeroPage',
                'catalogBaseUrl',
                'blogBaseUrl'
            ));
        }

        // 3. LAYOUT: SITIO GENERAL (Comportamiento clásico)
        $page = Schema::hasTable('pages')
            ? Page::where('slug', 'inicio')->first()
            : null;

        return view('welcome', compact('page'));
    }
}