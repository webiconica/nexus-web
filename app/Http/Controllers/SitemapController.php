<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\TenantContext;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $tenant  = TenantContext::current();
        $baseUrl = $this->resolveBaseUrl($tenant);

        $urls = [];

        // 1. Página principal
        $urls[] = [
            'loc'        => $baseUrl . '/',
            'lastmod'    => now()->toAtomString(),
            'changefreq' => 'daily',
            'priority'   => '1.0',
        ];

        // 2. Páginas dinámicas
        if (class_exists(Page::class) && Schema::hasTable('pages')) {
            $pagesQuery = Page::where('slug', '!=', 'inicio');

            if (Schema::hasColumn('pages', 'is_published')) {
                $pagesQuery->where('is_published', true);
            } elseif (Schema::hasColumn('pages', 'is_active')) {
                $pagesQuery->where('is_active', true);
            }

            foreach ($pagesQuery->get(['slug', 'updated_at']) as $page) {
                $urls[] = [
                    'loc'        => "{$baseUrl}/{$page->slug}",
                    'lastmod'    => optional($page->updated_at)->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority'   => '0.8',
                ];
            }
        }

        // 3. Blog y entradas publicadas (excluyendo programadas a futuro)
        if (class_exists(Post::class) && Schema::hasTable('posts')) {
            $posts = Post::where('is_published', true)
                ->where(function ($q) {
                    $q->whereNull('published_at')
                      ->orWhere('published_at', '<=', now());
                })
                ->latest('published_at')
                ->get(['slug', 'updated_at', 'published_at']);

            if ($posts->isNotEmpty()) {
                $urls[] = [
                    'loc'        => "{$baseUrl}/blog",
                    'lastmod'    => optional($posts->first()->updated_at)->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'daily',
                    'priority'   => '0.8',
                ];

                foreach ($posts as $post) {
                    $urls[] = [
                        'loc'        => "{$baseUrl}/blog/{$post->slug}",
                        'lastmod'    => optional($post->updated_at ?? $post->published_at)->toAtomString() ?? now()->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority'   => '0.7',
                    ];
                }
            }
        }

        // 4. Catálogo: Índice, Categorías Activas y Productos Activos
        if (class_exists(Product::class) && Schema::hasTable('products')) {
            $products = Product::where('is_active', true)
                ->latest('updated_at')
                ->get(['slug', 'updated_at']);

            if ($products->isNotEmpty()) {
                $urls[] = [
                    'loc'        => "{$baseUrl}/catalogo",
                    'lastmod'    => optional($products->first()->updated_at)->toAtomString() ?? now()->toAtomString(),
                    'changefreq' => 'daily',
                    'priority'   => '0.9',
                ];

                if (class_exists(ProductCategory::class) && Schema::hasTable('product_categories')) {
                    $categories = ProductCategory::where('is_active', true)
                        ->orderBy('sort_order')
                        ->get(['slug', 'updated_at']);

                    foreach ($categories as $category) {
                        $urls[] = [
                            'loc'        => "{$baseUrl}/catalogo/categoria/{$category->slug}",
                            'lastmod'    => optional($category->updated_at)->toAtomString() ?? now()->toAtomString(),
                            'changefreq' => 'weekly',
                            'priority'   => '0.8',
                        ];
                    }
                }

                foreach ($products as $product) {
                    $urls[] = [
                        'loc'        => "{$baseUrl}/catalogo/{$product->slug}",
                        'lastmod'    => optional($product->updated_at)->toAtomString() ?? now()->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority'   => '0.8',
                    ];
                }
            }
        }

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $item) {
            $loc  = htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8');
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$item['lastmod']}</lastmod>\n";
            $xml .= "    <changefreq>{$item['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$item['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    protected function resolveBaseUrl($tenant): string
    {
        if (request()->route('tenantSlug')) {
            return rtrim(url('/s/' . request()->route('tenantSlug')), '/');
        }

        if ($tenant && !empty($tenant->custom_domain)) {
            $domain = preg_replace('#^https?://#i', '', trim((string) $tenant->custom_domain));
            return 'https://' . rtrim($domain, '/');
        }

        return rtrim(url('/'), '/');
    }
}