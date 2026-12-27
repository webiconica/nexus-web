<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\CatalogKnowledgeService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with('category')->latest();

        if ($request->filled('q')) {
            $search = trim((string) $request->query('q'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        $products = $query->paginate(20)->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        $categories = ProductCategory::whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $product = null;

        return view('admin.products.create', compact('categories', 'product'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAndPrepare($request);

        Product::create($data);
        $this->clearKnowledgeCache();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Producto creado correctamente.');
    }

    public function edit(Product $product): View
    {
        $categories = ProductCategory::whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return view('admin.products.edit', compact('categories', 'product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validateAndPrepare($request, $product);

        $product->update($data);
        $this->clearKnowledgeCache();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->datasheet_path && Storage::disk('public')->exists($product->datasheet_path)) {
            Storage::disk('public')->delete($product->datasheet_path);
        }

        $product->delete();
        $this->clearKnowledgeCache();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Producto eliminado correctamente.');
    }

    protected function validateAndPrepare(Request $request, ?Product $product = null): array
    {
        $tenantId = TenantContext::id();

        if (!$request->filled('slug') && $request->filled('name')) {
            $request->merge(['slug' => Str::slug((string) $request->input('name'))]);
        }

        $slugRule = Rule::unique('products', 'slug')->where('tenant_id', $tenantId);
        if ($product) {
            $slugRule->ignore($product->id);
        }

        $validated = $request->validate([
            'name'              => 'required|string|max:200',
            'slug'              => ['required', 'string', 'max:210', $slugRule],
            'category_id'       => [
                'nullable',
                Rule::exists('product_categories', 'id')->where('tenant_id', $tenantId),
            ],
            'sku'               => 'nullable|string|max:80',
            'price'             => 'nullable|numeric|min:0|max:99999999.99',
            'currency'          => 'nullable|string|size:3',
            'short_description' => 'nullable|string|max:500',
            'description'       => 'nullable|string',
            'specifications'    => 'nullable|string',
            'variants'          => 'nullable|string',
            'image'             => 'nullable|string|max:500',
            'gallery'           => 'nullable|string',
            'datasheet_file'    => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:8192',
            'meta_title'        => 'nullable|string|max:160',
            'meta_description'  => 'nullable|string|max:255',
        ]);

        $specs       = $this->decodeJsonArray($request->input('specifications'));
        $rawVariants = $this->decodeJsonArray($request->input('variants'));
        $rawGallery  = $this->decodeJsonArray($request->input('gallery'));

        // Limpiar y deduplicar galería y portada
        $gallery = [];
        foreach ($rawGallery as $url) {
            if (is_string($url)) {
                $clean = trim($url);
                if ($clean !== '' && !in_array($clean, $gallery, true)) {
                    $gallery[] = $clean;
                }
            }
        }

        $coverImage = trim((string) ($validated['image'] ?? ''));
        if ($coverImage !== '') {
            // Asegurar que la portada esté al principio de la galería
            $gallery = array_values(array_filter($gallery, fn ($u) => $u !== $coverImage));
            array_unshift($gallery, $coverImage);
        } else {
            $coverImage = $gallery[0] ?? '';
        }

        // Normalizar esquema flexible de variantes
        $variants = $this->normalizeVariants($rawVariants);

        // Subir y guardar ficha técnica en carpeta aislada del tenant
        $datasheetPath = $product?->datasheet_path;
        if ($request->hasFile('datasheet_file')) {
            if ($datasheetPath && Storage::disk('public')->exists($datasheetPath)) {
                Storage::disk('public')->delete($datasheetPath);
            }
            $datasheetPath = $request->file('datasheet_file')
                ->store("tenants/{$tenantId}/datasheets", 'public');
        }

        return [
            'category_id'       => $validated['category_id'] ?: null,
            'name'              => trim($validated['name']),
            'slug'              => Str::slug($validated['slug']),
            'sku'               => !empty($validated['sku']) ? trim($validated['sku']) : null,
            'price'             => $validated['price'] !== null && $validated['price'] !== '' ? (float) $validated['price'] : null,
            'currency'          => strtoupper($validated['currency'] ?? 'MXN'),
            'short_description' => $validated['short_description'] ?? null,
            'description'       => $validated['description'] ?? null,
            'specifications'    => array_values(array_filter($specs, fn ($row) => is_array($row) && (!empty(trim((string) ($row['label'] ?? ''))) || !empty(trim((string) ($row['value'] ?? '')))))),
            'variants'          => $variants,
            'image'             => $coverImage !== '' ? $coverImage : null,
            'gallery'           => $gallery,
            'datasheet_path'    => $datasheetPath,
            'is_featured'       => $request->boolean('is_featured'),
            'is_active'         => $request->boolean('is_active'),
            'meta_title'        => $validated['meta_title'] ?? null,
            'meta_description'  => $validated['meta_description'] ?? null,
        ];
    }

    protected function normalizeVariants(array $raw): array
    {
        if (empty($raw)) {
            return [];
        }

        $sourceGroups = [];
        $sourceCombos = [];

        if (array_key_exists('groups', $raw) || array_key_exists('combinations', $raw)) {
            $sourceGroups = is_array($raw['groups'] ?? null) ? $raw['groups'] : [];
            $sourceCombos = is_array($raw['combinations'] ?? null) ? $raw['combinations'] : [];
        } else {
            // Compatibilidad con formato antiguo [{ name, options }]
            foreach ($raw as $legacy) {
                if (!is_array($legacy) || empty($legacy['name'])) {
                    continue;
                }
                $sourceGroups[] = [
                    'name'     => $legacy['name'],
                    'required' => true,
                    'values'   => array_map(fn ($opt) => [
                        'label'      => (string) $opt,
                        'price_type' => 'none',
                        'price'      => null,
                        'sku'        => '',
                        'image'      => '',
                        'available'  => true,
                    ], is_array($legacy['options'] ?? null) ? $legacy['options'] : []),
                ];
            }
        }

        $groups = [];
        foreach ($sourceGroups as $group) {
            if (!is_array($group)) {
                continue;
            }
            $name = trim((string) ($group['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $values = [];
            $seenLabels = [];
            foreach (($group['values'] ?? []) as $val) {
                if (!is_array($val)) {
                    continue;
                }
                $label = trim((string) ($val['label'] ?? ''));
                if ($label === '') {
                    continue;
                }

                $lowerKey = mb_strtolower($label);
                if (isset($seenLabels[$lowerKey])) {
                    continue;
                }
                $seenLabels[$lowerKey] = true;

                $priceType = in_array(($val['price_type'] ?? 'none'), ['none', 'fixed', 'delta', 'quote'], true)
                    ? $val['price_type']
                    : 'none';

                $rawPrice = $val['price'] ?? null;
                $price = ($priceType === 'fixed' || $priceType === 'delta') && $rawPrice !== null && $rawPrice !== '' && is_numeric($rawPrice)
                    ? round((float) $rawPrice, 2)
                    : null;

                $values[] = [
                    'label'      => $label,
                    'price_type' => $priceType,
                    'price'      => $price,
                    'sku'        => trim((string) ($val['sku'] ?? '')),
                    'image'      => trim((string) ($val['image'] ?? '')),
                    'available'  => array_key_exists('available', $val) ? (bool) $val['available'] : true,
                ];
            }

            if (!empty($values)) {
                $groups[] = [
                    'name'     => $name,
                    'required' => array_key_exists('required', $group) ? (bool) $group['required'] : true,
                    'values'   => $values,
                ];
            }
        }

        if (empty($groups)) {
            return [];
        }

        // Indexar etiquetas válidas por grupo para depurar combinaciones huérfanas
        $validMap = [];
        foreach ($groups as $g) {
            $validMap[$g['name']] = array_map(fn ($v) => $v['label'], $g['values']);
        }

        $combinations = [];
        foreach ($sourceCombos as $combo) {
            if (!is_array($combo) || empty($combo['match']) || !is_array($combo['match'])) {
                continue;
            }

            $match = [];
            $isValid = true;
            foreach ($combo['match'] as $gk => $gv) {
                $k = trim((string) $gk);
                $v = trim((string) $gv);
                if (!isset($validMap[$k]) || !in_array($v, $validMap[$k], true)) {
                    $isValid = false;
                    break;
                }
                $match[$k] = $v;
            }

            if (!$isValid || empty($match)) {
                continue;
            }

            $rawPrice  = $combo['price'] ?? null;
            $price     = ($rawPrice !== null && $rawPrice !== '' && is_numeric($rawPrice)) ? round((float) $rawPrice, 2) : null;
            $sku       = trim((string) ($combo['sku'] ?? ''));
            $image     = trim((string) ($combo['image'] ?? ''));
            $available = array_key_exists('available', $combo) ? (bool) $combo['available'] : true;

            // Solo conservar combinaciones que aportan algún dato o regla específica
            if ($price === null && $sku === '' && $image === '' && $available === true) {
                continue;
            }

            $combinations[] = [
                'match'     => $match,
                'price'     => $price,
                'sku'       => $sku,
                'image'     => $image,
                'available' => $available,
            ];
        }

        return [
            'version'      => 2,
            'groups'       => $groups,
            'combinations' => $combinations,
        ];
    }

    protected function decodeJsonArray(?string $raw): array
    {
        if (empty($raw)) {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function clearKnowledgeCache(): void
    {
        $tenantId = TenantContext::id();
        CatalogKnowledgeService::clearCache($tenantId);
        Cache::forget("chatbot_site_knowledge_tenant_{$tenantId}_v4");
        Cache::forget("widget_knowledge_tenant_{$tenantId}_v4");
    }
}