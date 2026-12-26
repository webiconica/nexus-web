<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    protected static ?Tenant $currentTenant = null;
    protected static bool $explicitlyEmpty = false;
    protected static ?int $resolvedAuthTenantId = null;
    protected static ?Tenant $resolvedAuthTenant = null;

    public static function set(?Tenant $tenant): void
    {
        self::$currentTenant = $tenant;
        self::$explicitlyEmpty = ($tenant === null);
    }

    /**
     * Marca explícitamente que la petición actual NO tiene tenant activo
     * (evita caer en el fallback público del Tenant #1).
     */
    public static function setNone(): void
    {
        self::$currentTenant = null;
        self::$explicitlyEmpty = true;
        self::$resolvedAuthTenantId = null;
        self::$resolvedAuthTenant = null;
    }

    public static function isExplicitlyEmpty(): bool
    {
        return self::$explicitlyEmpty;
    }

    public static function clear(): void
    {
        self::$currentTenant = null;
        self::$explicitlyEmpty = false;
        self::$resolvedAuthTenantId = null;
        self::$resolvedAuthTenant = null;
    }

    public static function current(): ?Tenant
    {
        if (self::$explicitlyEmpty) {
            return null;
        }

        if (self::$currentTenant !== null) {
            return self::$currentTenant;
        }

        if (Auth::check()) {
            $user = Auth::user();
            $sessionTenantId = (int) session('active_tenant_id', 0);

            if ($sessionTenantId > 0 && method_exists($user, 'canAccessTenant') && $user->canAccessTenant($sessionTenantId)) {
                return self::resolveCachedTenant($sessionTenantId);
            }

            if (!empty($user->tenant_id)) {
                $userTenantId = (int) $user->tenant_id;
                if (!method_exists($user, 'canAccessTenant') || $user->canAccessTenant($userTenantId)) {
                    return self::resolveCachedTenant($userTenantId);
                }
            }

            // Usuario autenticado sin sitio asignado: NUNCA caer al Tenant #1
            return null;
        }

        // Fallback público solo para visitantes anónimos
        return Tenant::find(1);
    }

    public static function id(): ?int
    {
        return self::current()?->id;
    }

    protected static function resolveCachedTenant(int $tenantId): ?Tenant
    {
        if (self::$resolvedAuthTenantId !== $tenantId) {
            self::$resolvedAuthTenant = Tenant::find($tenantId);
            self::$resolvedAuthTenantId = $tenantId;
        }

        return self::$resolvedAuthTenant;
    }

    /**
     * Resuelve el tenant desde una petición pública (API Key, token de widget o dominio)
     */
    public static function resolveFromRequest(Request $request): ?Tenant
    {
        $apiKey = $request->header('X-API-Key')
            ?? $request->bearerToken()
            ?? $request->query('key')
            ?? $request->input('api_key');

        if (!empty($apiKey)) {
            $tenant = Tenant::where('api_key', trim($apiKey))
                ->where('is_active', true)
                ->first();

            if ($tenant) {
                self::set($tenant);
                return $tenant;
            }
        }

        $host = strtolower($request->getHost());
        $hostWithoutWww = preg_replace('/^www\./', '', $host);
        $subdomain = explode('.', $hostWithoutWww)[0];

        $tenantByDomain = Tenant::where('is_active', true)
            ->where(function ($query) use ($host, $hostWithoutWww, $subdomain) {
                $query->where('custom_domain', $host)
                    ->orWhere('custom_domain', $hostWithoutWww)
                    ->orWhere('slug', $subdomain);
            })
            ->first();

        if ($tenantByDomain) {
            self::set($tenantByDomain);
            return $tenantByDomain;
        }

        return self::current();
    }
}