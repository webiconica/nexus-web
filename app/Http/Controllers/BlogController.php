<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $categories = PostCategory::where('is_active', true)
            ->withCount(['posts' => function ($q) {
                $q->where('is_published', true)
                  ->where(function ($sub) {
                      $sub->whereNull('published_at')
                          ->orWhere('published_at', '<=', now());
                  });
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $activeCategory = null;
        if ($request->filled('categoria')) {
            $activeCategory = PostCategory::where('slug', $request->input('categoria'))
                ->where('is_active', true)
                ->first();
        }

        $query = Post::with('category')
            ->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')
                  ->orWhere('published_at', '<=', now());
            });

        if ($activeCategory) {
            $query->where('post_category_id', $activeCategory->id);
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        $posts = $query->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('blog.index', compact('posts', 'categories', 'activeCategory'));
    }

    public function show($slug)
    {
        $post = Post::with('category')
            ->where('slug', $slug)
            ->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')
                  ->orWhere('published_at', '<=', now());
            })
            ->firstOrFail();

        $relatedPosts = Post::with('category')
            ->where('id', '!=', $post->id)
            ->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')
                  ->orWhere('published_at', '<=', now());
            })
            ->when($post->post_category_id, function ($q) use ($post) {
                $q->where('post_category_id', $post->post_category_id);
            })
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('blog.show', compact('post', 'relatedPosts'));
    }
}