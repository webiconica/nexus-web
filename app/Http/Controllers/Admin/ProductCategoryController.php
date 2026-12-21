<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductCategoryController extends Controller
{
    public function index(): View
    {
        $categories = ProductCategory::whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->withCount('products')->orderBy('sort_order')])
            ->withCount('products')
            ->orderBy('sort_order')
            ->get();

        return view('admin.products.categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = TenantContext::id();

        if (!$request->filled('slug') && $request->filled('name')) {
            $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:150',
            'slug'        => [
                'required',
                'string',
                'max:160',
                Rule::unique('product_categories', 'slug')->where('tenant_id', $tenantId),
            ],
            'parent_id'   => [
                'nullable',
                Rule::exists('product_categories', 'id')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('parent_id'),
            ],
            'description' => 'nullable|string|max:1000',
            'image'       => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ]);

        $validated['slug']       = Str::slug($validated['slug']);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active']  = $request->boolean('is_active', true);

        ProductCategory::create($validated);

        return redirect()
            ->route('admin.product-categories.index')
            ->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, ProductCategory $category): RedirectResponse
    {
        $tenantId = TenantContext::id();

        if (!$request->filled('slug') && $request->filled('name')) {
            $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:150',
            'slug'        => [
                'required',
                'string',
                'max:160',
                Rule::unique('product_categories', 'slug')
                    ->where('tenant_id', $tenantId)
                    ->ignore($category->id),
            ],
            'parent_id'   => [
                'nullable',
                Rule::notIn([$category->id]),
                Rule::exists('product_categories', 'id')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('parent_id'),
            ],
            'description' => 'nullable|string|max:1000',
            'image'       => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ]);

        // Evitar convertir en subcategoría a una categoría que ya tiene hijos
        if (!empty($validated['parent_id']) && $category->children()->exists()) {
            return back()->with('error', 'No puedes asignar una categoría padre a una categoría que ya tiene subcategorías.');
        }

        $validated['slug']       = Str::slug($validated['slug']);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active']  = $request->boolean('is_active');

        $category->update($validated);

        return redirect()
            ->route('admin.product-categories.index')
            ->with('success', 'Categoría actualizada correctamente.');
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        $category->delete();

        return redirect()
            ->route('admin.product-categories.index')
            ->with('success', 'Categoría eliminada correctamente.');
    }
}