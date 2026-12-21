<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CatalogKnowledgeService
{
    public function buildPromptContext(string $userMessage = '', int $limit = 30): string
    {
        if (!class_exists(Product::class) || !Schema::hasTable('products')) {
            return '';
        }

        $tenant   = TenantContext::current();
        $tenantId = $tenant?->id ?? 1;
        $baseUrl  = $this->resolveBaseUrl($tenant);

        // Cacheamos arreglos puros (compatibles con serializable_classes=false de Laravel 13)
        $catalogData = Cache::remember("chatbot_catalog_tenant_{$tenantId}", 600, function () {
            $categories = class_exists(ProductCategory::class) && Schema::hasTable('product_categories')
                ? ProductCategory::where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug'])
                    ->map(fn ($c) => [
                        'id'   => $c->id,
                        'name' => $c->name,
                        'slug' => $c->slug,
                    ])
                    ->all()
                : [];

            $productsQuery = Product::where('is_active', true)
                ->orderByDesc('is_featured')
                ->latest('id');

            if (method_exists(Product::class, 'category')) {
                $productsQuery->with('category:id,name,slug');
            }

            $products = $productsQuery->take(120)->get([
                'id',
                'category_id',
                'name',
                'slug',
                'sku',
                'price',
                'currency',
                'short_description',
                'is_featured',
            ])->map(fn ($p) => [
                'id'                => $p->id,
                'name'              => $p->name,
                'slug'              => $p->slug,
                'sku'               => $p->sku,
                'price'             => $p->price,
                'currency'          => $p->currency,
                'short_description' => $p->short_description,
                'is_featured'       => (bool) $p->is_featured,
                'category_name'     => $p->category?->name,
            ])->all();

            return [
                'categories' => $categories,
                'products'   => $products,
            ];
        });

        $products   = collect(is_array($catalogData['products'] ?? null) ? $catalogData['products'] : []);
        $categories = collect(is_array($catalogData['categories'] ?? null) ? $catalogData['categories'] : []);

        if ($products->isEmpty()) {
            return '';
        }

        $selected = $this->rankProductsForMessage($products, $userMessage, $limit);

        $lines   = [];
        $lines[] = "=== CATÁLOGO OFICIAL DE PRODUCTOS Y SERVICIOS ===";
        $lines[] = "URL general del catálogo: {$baseUrl}/catalogo";

        if ($categories->isNotEmpty()) {
            $catList = $categories->map(fn ($c) => "{$c['name']} ({$baseUrl}/catalogo/categoria/{$c['slug']})")->implode(' | ');
            $lines[] = "Categorías activas: {$catList}";
        }

        $lines[] = "\nProductos disponibles:";

        foreach ($selected as $product) {
            $priceText = is_numeric($product['price'] ?? null)
                ? '$' . number_format((float) $product['price'], 2) . ' ' . (!empty($product['currency']) ? $product['currency'] : 'MXN')
                : 'Precio a cotizar';

            $catName   = !empty($product['category_name']) ? " | Categoría: {$product['category_name']}" : '';
            $skuText   = !empty($product['sku']) ? " | SKU: {$product['sku']}" : '';
            $shortDesc = !empty($product['short_description'])
                ? ' | Resumen: ' . Str::limit(trim(strip_tags((string) $product['short_description'])), 130)
                : '';

            $url = "{$baseUrl}/catalogo/{$product['slug']}";

            $lines[] = "- {$product['name']}{$catName}{$skuText} | {$priceText}{$shortDesc} | Ver ficha: {$url}";
        }

        $lines[] = "\nREGLAS SOBRE EL CATÁLOGO:";
        $lines[] = "1. Usa EXCLUSIVAMENTE los precios, nombres y enlaces anteriores. Nunca inventes precios, descuentos ni productos que no estén en esta lista.";
        $lines[] = "2. Cuando recomiendes un producto, comparte su enlace directo y recuérdale al usuario que puede agregarlo al carrito para cotizar por WhatsApp o dejar su nombre y número aquí mismo.";
        $lines[] = "3. Si un producto dice 'Precio a cotizar', indícale que requiere cotización personalizada y solicita su nombre y WhatsApp.";

        return implode("\n", $lines);
    }

    public static function clearCache(?int $tenantId = null): void
    {
        $id = $tenantId ?? TenantContext::id() ?? 1;
        Cache::forget("chatbot_catalog_tenant_{$id}");
    }

    protected function rankProductsForMessage($products, string $message, int $limit)
    {
        $clean = Str::lower(trim($message));
        if ($clean === '' || $products->count() <= $limit) {
            return $products->take($limit);
        }

        $terms = collect(preg_split('/[\s,.;:?¿!¡]+/u', $clean))
            ->filter(fn ($w) => mb_strlen($w) >= 3)
            ->unique()
            ->values();

        if ($terms->isEmpty()) {
            return $products->take($limit);
        }

        return $products->sortByDesc(function ($product) use ($terms) {
            $haystack = Str::lower(
                implode(' ', [
                    $product['name'] ?? '',
                    $product['sku'] ?? '',
                    $product['short_description'] ?? '',
                    $product['category_name'] ?? '',
                ])
            );

            $score = !empty($product['is_featured']) ? 1 : 0;
            foreach ($terms as $term) {
                if (str_contains($haystack, $term)) {
                    $score += 5;
                }
            }

            return $score;
        })->take($limit)->values();
    }

    protected function resolveBaseUrl($tenant): string
    {
        if ($tenant && !empty($tenant->custom_domain)) {
            $domain = preg_replace('#^https?://#i', '', trim((string) $tenant->custom_domain));
            return 'https://' . rtrim($domain, '/');
        }

        if ($tenant && $tenant->id !== 1 && !empty($tenant->slug)) {
            return rtrim(url("/s/{$tenant->slug}"), '/');
        }

        return rtrim(url('/'), '/');
    }
}