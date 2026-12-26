<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantPlanFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $tenant = TenantContext::current();

        if (!$tenant) {
            $message = 'Selecciona o crea un sitio activo para usar esta función.';

            if ($request->expectsJson()) {
                return response()->json(['error' => $message], 403);
            }

            return redirect()
                ->route('admin.sites.index')
                ->with('error', $message);
        }

        // Super Admin en Tenant #1 o cuentas internas pasan siempre
        if ($tenant->id === 1 || $tenant->hasPlanFeature($feature)) {
            return $next($request);
        }

        $label = match ($feature) {
            'blog'    => 'el módulo de Blog',
            'catalog' => 'el Catálogo y Tienda WhatsApp',
            default   => 'esta herramienta',
        };

        $message = "Tu plan actual ({$tenant->planName()}) no incluye {$label}. Actualiza al Plan Comercial ($999/año) o a un Plan con IA para desbloquearlo.";

        if ($request->expectsJson()) {
            return response()->json(['error' => $message], 403);
        }

        return redirect()
            ->route('admin.billing.index')
            ->with('error', $message);
    }
}