<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TenantSwitchController extends Controller
{
    public function switch(Request $request, Tenant $tenant): RedirectResponse
    {
        $user = $request->user();

        if (!$user || !$user->canAccessTenant($tenant->id)) {
            abort(403, 'No tienes permiso para administrar este sitio.');
        }

        $request->session()->put('active_tenant_id', $tenant->id);
        TenantContext::set($tenant);

        $targetRoute = $tenant->crm_only_mode ? 'admin.crm.index' : 'dashboard';

        return redirect()
            ->route($targetRoute)
            ->with('success', "Ahora estás administrando: {$tenant->name}");
    }
}