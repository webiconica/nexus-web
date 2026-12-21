<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\TenantCloner;
use App\Services\TenantContext;
use App\Services\TenantProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClientSiteController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $sites = $user->accessibleTenants();
        $currentTenant = TenantContext::current();
        $maxSites = $user->maxSitesLimit();
        $remainingSlots = $user->remainingSiteSlots();
        $canCreate = $user->canCreateMoreSites();

        return view('admin.sites.index', compact(
            'sites',
            'currentTenant',
            'maxSites',
            'remainingSlots',
            'canCreate'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user->canCreateMoreSites()) {
            $limit = $user->maxSitesLimit();
            return back()->with(
                'error',
                "Has alcanzado el límite de {$limit} sitio(s) incluidos en tu cuenta. Solicita ampliar tu plan para crear más sitios."
            );
        }

        if ($request->filled('custom_domain')) {
            $request->merge([
                'custom_domain' => $this->normalizeDomain($request->input('custom_domain')),
            ]);
        }

        $validated = $request->validate([
            'name'                     => 'required|string|max:150',
            'custom_domain'            => 'nullable|string|max:150|unique:tenants,custom_domain',
            'crm_only_mode'            => 'nullable|boolean',
            'source_tenant_id'         => 'nullable|integer|exists:tenants,id',
            'clone_settings'           => 'nullable|boolean',
            'clone_menus'              => 'nullable|boolean',
            'clone_pages'              => 'nullable|boolean',
            'clone_catalog'            => 'nullable|boolean',
            'clone_blog'               => 'nullable|boolean',
            'clone_media'              => 'nullable|boolean',
            'clone_replace_brand_name' => 'nullable|boolean',
        ], [
            'custom_domain.unique' => 'Ese dominio ya está registrado en la plataforma.',
        ]);

        // Verificar permiso sobre el sitio a clonar (un cliente solo puede clonar sitios propios)
        $sourceTenant = null;
        if (!empty($validated['source_tenant_id'])) {
            $sourceId = (int) $validated['source_tenant_id'];
            if (!$user->canAccessTenant($sourceId)) {
                abort(403, 'No tienes permiso para duplicar el sitio seleccionado.');
            }
            $sourceTenant = Tenant::findOrFail($sourceId);
        }

        $baseTenant = $sourceTenant ?? $user->tenant ?? TenantContext::current();
        $isSuperAdmin = $user->isSuperAdmin();

        $newTenant = DB::transaction(function () use ($validated, $request, $user, $baseTenant, $sourceTenant, $isSuperAdmin) {
            $tenant = Tenant::create([
                'name'                => trim($validated['name']),
                'slug'                => Str::slug($validated['name']) . '-' . Str::lower(Str::random(4)),
                'custom_domain'       => !empty($validated['custom_domain']) ? $validated['custom_domain'] : null,
                'allowed_origins'     => ['*'],
                'plan'                => $baseTenant?->plan ?? 'emprendedor',
                'monthly_chat_limit'  => $baseTenant?->monthly_chat_limit ?? 350,
                'ai_credit_limit_mxn' => $isSuperAdmin ? null : 0.00,
                'ai_allow_byok'       => $baseTenant ? (bool) $baseTenant->ai_allow_byok : true,
                'crm_only_mode'       => $request->boolean('crm_only_mode'),
                'is_active'           => true,
            ]);

            $user->tenants()->syncWithoutDetaching([
                $tenant->id => ['role' => 'owner'],
            ]);

            if ($sourceTenant) {
                TenantCloner::clone($sourceTenant, $tenant, [
                    'settings'           => $request->boolean('clone_settings', true),
                    'menus'              => $request->boolean('clone_menus', true),
                    'pages'              => $request->boolean('clone_pages', true),
                    'catalog'            => $request->boolean('clone_catalog', false),
                    'blog'               => $request->boolean('clone_blog', false),
                    'media'              => $request->boolean('clone_media', true),
                    'replace_brand_name' => $request->boolean('clone_replace_brand_name', true),
                ], $user->email);
            } else {
                TenantProvisioner::provision($tenant, $user->email);
            }

            return $tenant;
        });

        // Cambiar automáticamente el contexto de sesión al nuevo sitio
        $request->session()->put('active_tenant_id', $newTenant->id);
        TenantContext::set($newTenant);

        $targetRoute = $newTenant->crm_only_mode ? 'admin.crm.index' : 'admin.settings.index';
        $message = $sourceTenant
            ? "Sitio «{$newTenant->name}» duplicado desde «{$sourceTenant->name}» y activado. Ya puedes ajustarlo de forma independiente."
            : "Sitio «{$newTenant->name}» creado y activado. Ya puedes personalizar su marca, páginas y menú.";

        return redirect()
            ->route($targetRoute)
            ->with('success', $message);
    }

    protected function normalizeDomain(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $clean = strtolower(trim($raw));
        $clean = preg_replace('#^https?://#', '', $clean);
        $clean = preg_replace('#^www\.#', '', $clean);
        $clean = explode('/', $clean)[0];

        return $clean !== '' ? $clean : null;
    }
}