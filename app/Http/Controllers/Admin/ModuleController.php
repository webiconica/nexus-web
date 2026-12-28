<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModuleManager;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(): View
    {
        $tenant = TenantContext::current();
        $modules = ModuleManager::listForTenant($tenant);

        return view('admin.modules.index', [
            'tenant'     => $tenant,
            'coreModules'=> $modules['core'],
            'addons'     => $modules['addons'],
        ]);
    }

    public function toggle(Request $request, string $moduleKey): RedirectResponse
    {
        $config = config("modules.{$moduleKey}");
        abort_unless($config, 404);

        $tenant = TenantContext::current();
        $enable = $request->boolean('enabled');

        // Si es Add-on, solo se puede activar/desactivar si ya tiene licencia
        if (($config['type'] ?? 'core') === 'addon') {
            $map = ModuleManager::getTenantMap($tenant);
            if (!($map[$moduleKey]['is_purchased'] ?? false)) {
                return back()->with('error', 'Primero debes activar la licencia de esta herramienta.');
            }
        }

        // Si es módulo base bloqueado por plan, impedir encenderlo sin upgrade
        $planFeature = $config['plan_feature'] ?? null;
        if (
            $enable
            && $planFeature
            && $tenant->id !== 1
            && method_exists($tenant, 'hasPlanFeature')
            && !$tenant->hasPlanFeature($planFeature)
        ) {
            return redirect()
                ->route('admin.billing.index')
                ->with('error', "Tu plan actual no incluye {$config['name']}. Actualiza tu plan para activarlo.");
        }

        ModuleManager::setEnabled($tenant, $moduleKey, $enable);

        $status = $enable ? 'activado y visible en el menú' : 'ocultado del menú';
        return back()->with('success', "Módulo «{$config['name']}» {$status}.");
    }

    /**
     * Permite al Super Admin otorgar o revocar manualmente un Add-on al sitio activo.
     */
    public function grantAddon(Request $request, string $moduleKey): RedirectResponse
    {
        $config = config("modules.{$moduleKey}");
        abort_unless($config && ($config['type'] ?? '') === 'addon', 404);

        $tenant = TenantContext::current();
        $grant = $request->boolean('purchased');

        ModuleManager::setPurchased($tenant, $moduleKey, $grant);

        $action = $grant ? 'habilitada' : 'revocada';
        return back()->with('success', "Licencia de «{$config['name']}» {$action} para {$tenant->name}.");
    }
}