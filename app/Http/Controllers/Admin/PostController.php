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
}