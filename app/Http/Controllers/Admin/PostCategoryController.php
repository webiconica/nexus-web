<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PostCategory;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PostCategoryController extends Controller
{
    public function index(): View
    {
        $categories = PostCategory::withCount('posts')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.posts.categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantId = TenantContext::id();

        if (!$request->filled('slug') && $request->filled('name')) {
            $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:120',
            'slug'        => [
                'required',
                'string',
                'max:140',
                Rule::unique('post_categories', 'slug')->where('tenant_id', $tenantId),
            ],
            'description' => 'nullable|string|max:500',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ]);

        $validated['slug']       = Str::slug($validated['slug']);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active']  = $request->boolean('is_active', true);

        PostCategory::create($validated);

        return redirect()
            ->route('admin.post-categories.index')
            ->with('success', 'Categoría de blog creada correctamente.');
    }

    public function update(Request $request, PostCategory $postCategory): RedirectResponse
    {
        $tenantId = TenantContext::id();

        if (!$request->filled('slug') && $request->filled('name')) {
            $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:120',
            'slug'        => [
                'required',
                'string',
                'max:140',
                Rule::unique('post_categories', 'slug')
                    ->where('tenant_id', $tenantId)
                    ->ignore($postCategory->id),
            ],
            'description' => 'nullable|string|max:500',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ]);

        $validated['slug']       = Str::slug($validated['slug']);
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active']  = $request->boolean('is_active');

        $postCategory->update($validated);

        return redirect()
            ->route('admin.post-categories.index')
            ->with('success', 'Categoría de blog actualizada.');
    }

    public function destroy(PostCategory $postCategory): RedirectResponse
    {
        $postCategory->delete();

        return redirect()
            ->route('admin.post-categories.index')
            ->with('success', 'Categoría eliminada correctamente.');
    }
}