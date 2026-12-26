<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        TenantContext::clear();

        // 1. Panel administrativo: respeta el sitio activo en sesión (si el usuario tiene acceso)
        if ($request->is('admin', 'admin/*', 'dashboard', 'profile', 'leads/*')) {
            if (Auth::check()) {
                $user = Auth::user();
                $sessionTenantId = (int) $request->session()->get('active_tenant_id', 0);
                $activeTenant = null;

                if ($sessionTenantId > 0 && $user->canAccessTenant($sessionTenantId)) {
                    $activeTenant = Tenant::find($sessionTenantId);
                } elseif ($sessionTenantId > 0) {
                    $request->session()->forget('active_tenant_id');
                }

                if (!$activeTenant && !empty($user->tenant_id) && $user->canAccessTenant((int) $user->tenant_id)) {
                    $activeTenant = Tenant::find($user->tenant_id);
                }

                if (!$activeTenant && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                    $activeTenant = $user->accessibleTenants()->first();
                }

                if ($activeTenant) {
                    TenantContext::set($activeTenant);
                } else {
                    TenantContext::setNone();

                    // Permitir solo rutas que no requieren un sitio activo
                    $allowedWithoutSite = $request->is(
                        'dashboard',
                        'profile',
                        'profile/*',
                        'admin/mis-sitios',
                        'admin/mis-sitios/*',
                        'admin/cambiar-sitio/*',
                        'admin/ayuda-chat',
                        'admin/manual',
                        'admin/clientes',
                        'admin/clientes/*'
                    );

                    if (!$allowedWithoutSite) {
                        if ($request->expectsJson()) {
                            return response()->json(['error' => 'Crea o selecciona un sitio activo para continuar.'], 403);
                        }

                        return redirect()
                            ->route('admin.sites.index')
                            ->with('info', 'Crea tu primer sitio para acceder al panel.');
                    }
                }
            }

            return $next($request);
        }

        // 2. Vista previa pública: /s/{tenantSlug}/...
        if ($request->is('s/*')) {
            $tenantSlug = $request->segment(2);
            $previewTenant = Tenant::where('slug', $tenantSlug)
                ->where('is_active', true)
                ->firstOrFail();

            TenantContext::set($previewTenant);
            return $next($request);
        }

        // 3. Dominio propio o subdominio en producción
        $host = strtolower($request->getHost());
        $hostWithoutWww = preg_replace('/^www\./', '', $host);
        $subdomain = explode('.', $hostWithoutWww)[0];

        $tenant = Tenant::where('is_active', true)
            ->where(function ($query) use ($host, $hostWithoutWww, $subdomain) {
                $query->where('custom_domain', $host)
                    ->orWhere('custom_domain', $hostWithoutWww)
                    ->orWhere('slug', $subdomain);
            })
            ->first();

        TenantContext::set($tenant ?: Tenant::find(1));

        return $next($request);
    }
}