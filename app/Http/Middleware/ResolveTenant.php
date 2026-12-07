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

        // 1. Panel administrativo: usa el tenant del usuario autenticado
        if ($request->is('admin', 'admin/*', 'dashboard', 'profile')) {
            if (Auth::check() && !empty(Auth::user()->tenant_id)) {
                $userTenant = Tenant::find(Auth::user()->tenant_id);
                if ($userTenant) {
                    TenantContext::set($userTenant);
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