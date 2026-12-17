<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Services\TenantContext;
use Illuminate\Http\Request;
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

        // Páginas y posts aislados automáticamente por BelongsToTenant
        $pages = Page::select('id', 'title', 'slug')->get();
        $posts = Post::select('id', 'title', 'slug')->latest()->take(20)->get();

        return view('admin.menu.index', compact('menuItems', 'pages', 'posts'));
    }

    public function store(Request $request)
    {
        $tenantId = TenantContext::id();

        $validated = $request->validate([
            'location'  => 'required|in:header,footer',
            'title'     => 'required|string|max:100',
            'url'       => 'required|string|max:255',
            'target'    => 'required|in:_self,_blank',
            'parent_id' => [
                'nullable',
                Rule::exists('menu_items', 'id')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('parent_id'),
            ],
            'is_button' => 'nullable|boolean',
        ]);

        $validated['is_button'] = $request->has('is_button');
        $validated['sort_order'] = (int) MenuItem::where('location', $validated['location'])
            ->where('parent_id', $request->parent_id)
            ->max('sort_order') + 1;

        MenuItem::create($validated);

        MenuItem::clearCache($tenantId);

        return redirect()->route('admin.menu.index')->with('success', 'Elemento añadido al menú correctamente.');
    }

    public function update(Request $request, MenuItem $menuItem)
{
    $tenantId = TenantContext::id();

    $validated = $request->validate([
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
    if ($menuItem->children()->exists()) {
        $validated['parent_id'] = null;
    }

    $validated['is_button'] = $request->has('is_button');
    $menuItem->update($validated);

    MenuItem::clearCache($tenantId);

    return redirect()->route('admin.menu.index')->with('success', 'Elemento actualizado correctamente.');
}

    public function destroy(MenuItem $menuItem)
    {
        $tenantId = TenantContext::id();

        $menuItem->delete();

        MenuItem::clearCache($tenantId);

        return redirect()->route('admin.menu.index')->with('success', 'Elemento eliminado del menú.');
    }

    public function reorder(Request $request)
    {
        $tenantId = TenantContext::id();
        $items = $request->input('items', []);

        foreach ($items as $index => $itemData) {
            $parentId = !empty($itemData['parent_id']) ? (int) $itemData['parent_id'] : null;

            if ($parentId !== null && !MenuItem::where('id', $parentId)->whereNull('parent_id')->exists()) {
                $parentId = null;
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