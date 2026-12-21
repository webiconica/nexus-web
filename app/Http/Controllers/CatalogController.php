<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $categories = ProductCategory::where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $query = Product::with('category')->where('is_active', true);

        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        $products       = $query->latest()->paginate(12)->withQueryString();
        $activeCategory = null;
        $basePrefix     = $this->catalogBasePrefix($request);

        return view('catalog.index', compact('categories', 'products', 'activeCategory', 'basePrefix'));
    }

    public function category(Request $request, string $slug): View
    {
        $activeCategory = ProductCategory::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $categoryIds = $activeCategory->children()
            ->where('is_active', true)
            ->pluck('id')
            ->push($activeCategory->id);

        $categories = ProductCategory::where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $products = Product::with('category')
            ->where('is_active', true)
            ->whereIn('category_id', $categoryIds)
            ->latest()
            ->paginate(12);

        $basePrefix = $this->catalogBasePrefix($request);

        return view('catalog.index', compact('categories', 'products', 'activeCategory', 'basePrefix'));
    }

    public function show(Request $request, string $slug): View
    {
        $product = Product::with('category')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $related = Product::where('is_active', true)
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->take(4)
            ->get();

        $basePrefix = $this->catalogBasePrefix($request);

        return view('catalog.show', compact('product', 'related', 'basePrefix'));
    }

    protected function catalogBasePrefix(Request $request): string
    {
        if ($request->is('s/*')) {
            $tenant = TenantContext::current();
            return $tenant ? "/s/{$tenant->slug}/catalogo" : '/catalogo';
        }

        return '/catalogo';
    }
}