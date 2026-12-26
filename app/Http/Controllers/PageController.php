<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Setting;
use App\Models\Media;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    // 1. Vista pública para renderizar la landing dinámica
    public function show($slug)
    {
        $page = Page::where('slug', $slug)->firstOrFail();
        return view('dynamic-page', compact('page'));
    }

    // 2. Listado de páginas en el panel de administración
    public function index()
    {
        $pages = Page::latest()->paginate(10);
        return view('pages.index', compact('pages'));
    }

    // 3. Formulario de creación
    public function create()
    {
        if ($blocked = $this->ensurePageLimitNotReached()) {
            return $blocked;
        }

        $settings = Setting::whereIn('key', [
            'site_name',
            'site_description',
            'tailwind_config_script',
            'contact_directory_json',
            'turnstile_widget_code',
            'whatsapp_number',
        ])->pluck('value', 'key');

        // Formatear teléfonos y redes reales del directorio
        $contactLines = [];
        if (!empty($settings['contact_directory_json'])) {
            $dir = json_decode($settings['contact_directory_json'], true);
            foreach ($dir['phones'] ?? [] as $p) {
                if (empty($p['number'])) continue;
                $clean = preg_replace('/[^0-9]/', '', $p['number']);
                $uso = [];
                if (!empty($p['is_whatsapp'])) $uso[] = "WhatsApp (https://wa.me/{$clean})";
                if (!empty($p['is_call'])) $uso[] = "Llamadas directas (tel:{$clean})";
                $contactLines[] = "- {$p['label']}: {$p['number']} [" . implode(', ', $uso) . "]";
            }
            foreach ($dir['socials'] ?? [] as $s) {
                if (!empty($s['url'])) {
                    $contactLines[] = "- {$s['network']}: {$s['url']}";
                }
            }
        }

        // Obtener Turnstile real o fallback de .env
        $turnstileCode = trim($settings['turnstile_widget_code'] ?? '');
        if (empty($turnstileCode) && env('TURNSTILE_SITE_KEY')) {
            $turnstileCode = '<div class="cf-turnstile my-3" data-sitekey="' . env('TURNSTILE_SITE_KEY') . '"></div>';
        }

        $promptDefaults = [
            'site_name'        => $settings['site_name'] ?? config('app.name'),
            'site_description' => $settings['site_description'] ?? '',
            'tailwind_config'  => $settings['tailwind_config_script'] ?? '',
            'contact_info'     => implode("\n", $contactLines),
            'turnstile_code'   => $turnstileCode,
        ];

        // Últimas imágenes subidas del tenant activo para seleccionarlas con un clic
        if (class_exists(Media::class)) {
            $mediaLibrary = Media::latest()->take(30)->get()->map(fn($m) => [
                'url'  => asset('storage/' . ltrim($m->path ?? $m->file_path, '/')),
                'name' => $m->filename ?? basename($m->path ?? ''),
            ]);
        } else {
            $tenantFolder = 'tenants/' . TenantContext::id() . '/media';
            $files = array_reverse(Storage::disk('public')->files($tenantFolder));
            $mediaLibrary = collect($files)
                ->filter(fn($f) => in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp']))
                ->take(30)
                ->values()
                ->map(fn($f) => [
                    'url'  => asset('storage/' . $f),
                    'name' => basename($f),
                ]);
        }

        return view('pages.create', compact('promptDefaults', 'mediaLibrary'));
    }

    // 4. Guardar la nueva página en la BD
    public function store(Request $request)
    {

        if ($blocked = $this->ensurePageLimitNotReached()) {
            return $blocked;
        }
        // Normalizamos el slug ANTES de validar para que la regla unique evalúe el slug final real
        $request->merge([
            'slug' => Str::slug($request->input('slug') ?: $request->input('title')),
        ]);

        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pages', 'slug')->where('tenant_id', TenantContext::id()),
            ],
            'content' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'favicon_path' => 'nullable|string',
            'og_image_path' => 'nullable|string',
            'head_scripts' => 'nullable|string',
            'footer_scripts' => 'nullable|string',
        ], [
            'slug.unique' => 'Ya existe una página con esa URL (slug) en este sitio.',
        ]);

        Page::create($validatedData);

        return redirect()->route('admin.pages.index')->with('status', 'pagina-creada');
    }

    // 5. Formulario de edición
    public function edit(Page $page)
    {
        return view('pages.edit', compact('page'));
    }

    // 6. Actualizar la página existente
    public function update(Request $request, Page $page)
    {
        // Normalizamos el slug ANTES de validar
        $request->merge([
            'slug' => Str::slug($request->input('slug') ?: $request->input('title')),
        ]);

        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pages', 'slug')
                    ->where('tenant_id', TenantContext::id())
                    ->ignore($page->id),
            ],
            'content' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'favicon_path' => 'nullable|string',
            'og_image_path' => 'nullable|string',
            'head_scripts' => 'nullable|string',
            'footer_scripts' => 'nullable|string',
        ], [
            'slug.unique' => 'Ya existe otra página con esa URL (slug) en este sitio.',
        ]);

        $page->update($validatedData);

        return redirect()->route('admin.pages.index')->with('status', 'pagina-actualizada');
    }

    // 7. Eliminar página
    public function destroy(Page $page)
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('status', 'pagina-eliminada');
    }

    protected function ensurePageLimitNotReached(): ?\Illuminate\Http\RedirectResponse
    {
        $tenant = \App\Services\TenantContext::current();
        if (!$tenant || $tenant->id === 1) {
            return null;
        }

        $maxPages = $tenant->maxPages();
        if ($maxPages === null) {
            return null;
        }

        $currentCount = \App\Models\Page::count();
        if ($currentCount >= $maxPages) {
            return redirect()
                ->route('admin.pages.index')
                ->with(
                    'error',
                    "Alcanzaste el límite de {$maxPages} páginas de tu {$tenant->planName()}. Actualiza al Plan Comercial ($999/año) o a un Plan con IA para crear páginas ilimitadas."
                );
        }

        return null;
    }
}