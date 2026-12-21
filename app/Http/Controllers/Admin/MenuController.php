<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index()
    {
        $menuItems = MenuItem::whereNull('parent_id')
            ->orderBy('location', 'asc')
            ->orderBy('sort_order', 'asc')
            ->with('children')
            ->get();

        // Páginas y artículos aislados automáticamente por BelongsToTenant
        $pages = Schema::hasTable('pages')
            ? Page::select('id', 'title', 'slug')->orderBy('title')->get()
            : collect();

        $posts = Schema::hasTable('posts')
            ? Post::select('id', 'title', 'slug')->latest('id')->take(25)->get()
            : collect();

        $postCategories = class_exists(PostCategory::class) && Schema::hasTable('post_categories')
            ? PostCategory::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug'])
            : collect();

        $productCategories = class_exists(ProductCategory::class) && Schema::hasTable('product_categories')
            ? ProductCategory::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'parent_id'])
            : collect();

        $products = class_exists(Product::class) && Schema::hasTable('products')
            ? Product::where('is_active', true)
                ->latest('id')
                ->take(30)
                ->get(['id', 'name', 'slug'])
            : collect();

        return view('admin.menu.index', compact(
            'menuItems',
            'pages',
            'posts',
            'postCategories',
            'productCategories',
            'products'
        ));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::id();

        $validated =$request->validate([
            'location'  => 'required|in:header,footer',
            'title'     => 'required|string|max:100',
            'url'       => 'required|string|max:255',
            'target'    => 'required|in:_self,_blank',
            'parent_id' => [
                'nullable',
                Rule::exists('menu_items', 'id')
                    ->where('tenant_id', $tenantId)
                    ->where('location', $request->input('location'))
                    ->whereNull('parent_id'),
            ],
            'is_button' => 'nullable|boolean',
        ]);

        $validated['is_button'] =$request->has('is_button');
        $validated['sort_order'] = (int) MenuItem::where('location',$validated['location'])
            ->where('parent_id', $request->parent_id)
            ->max('sort_order') + 1;

        MenuItem::create($validated);

        MenuItem::clearCache($tenantId);

        return redirect()->route('admin.menu.index')
            ->with('success', 'Elemento añadido al menú correctamente.')
            ->with('active_tab', $validated['location']);
    }

    public function update(Request $request, MenuItem$menuItem)
    {
        $tenantId = TenantContext::id();

        $validated =$request->validate([
            'location'  => 'required|in:header,footer',
            'title'     => 'required|string|max:100',
            'url'       => 'required|string|max:255',
            'target'    => 'required|in:_self,_blank',
            'parent_id' => [
                'nullable',
                Rule::exists('menu_items', 'id')
                    ->where('tenant_id', $tenantId)
                    ->where('location', $request->input('location'))
                    ->whereNull('parent_id'),
                Rule::notIn([$menuItem->id]),
            ],
            'is_button' => 'nullable|boolean',
        ]);

        // Si este elemento ya tiene hijos, no puede convertirse en submenú
        if ($menuItem->children()->exists()) {$validated['parent_id'] = null;
        }

        $validated['is_button'] =$request->has('is_button');
        $menuItem->update($validated);

        MenuItem::clearCache($tenantId);

        return redirect()->route('admin.menu.index')
            ->with('success', 'Elemento actualizado correctamente.')
            ->with('active_tab', $validated['location']);
    }

    public function destroy(MenuItem $menuItem)
    {
        $tenantId = TenantContext::id();
        $location =$menuItem->location ?? 'header';

        $menuItem->delete();

        MenuItem::clearCache($tenantId);

        return redirect()->route('admin.menu.index')
            ->with('success', 'Elemento eliminado del menú.')
            ->with('active_tab', $location);
    }

    public function reorder(Request $request)
    {
        $tenantId = TenantContext::id();
        $items =$request->input('items', []);

        foreach ($items as$index => $itemData) {$parentId = !empty($itemData['parent_id']) ? (int)$itemData['parent_id'] : null;

            if ($parentId !== null && !MenuItem::where('id', $parentId)->whereNull('parent_id')->exists()) {$parentId = null;
            }

            MenuItem::where('id', $itemData['id'])->update([
                'sort_order' => $index,
                'parent_id'  => $parentId,
            ]);
        }

        MenuItem::clearCache($tenantId);

        return response()->json(['status' => 'success']);
    }
}