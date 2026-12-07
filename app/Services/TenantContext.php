<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    protected static ?Tenant $currentTenant = null;
    protected static ?int $resolvedAuthTenantId = null;
    protected static ?Tenant $resolvedAuthTenant = null;

    public static function set(?Tenant $tenant): void
    {
        self::$currentTenant = $tenant;
    }

    public static function clear(): void
    {
        self::$currentTenant = null;
        self::$resolvedAuthTenantId = null;
        self::$resolvedAuthTenant = null;
    }

    public static function current(): ?Tenant
    {
        if (self::$currentTenant !== null) {
            return self::$currentTenant;
        }

        if (Auth::check() && !empty(Auth::user()->tenant_id)) {
            $userTenantId = (int) Auth::user()->tenant_id;

            if (self::$resolvedAuthTenantId !== $userTenantId) {
                self::$resolvedAuthTenant = Tenant::find($userTenantId);
                self::$resolvedAuthTenantId = $userTenantId;
            }

            return self::$resolvedAuthTenant;
        }

        // Fallback público sin guardarlo en $currentTenant para no pisar sesiones autenticadas
        return Tenant::find(1);
    }

    public static function id(): int
    {
        if (self::$currentTenant !== null) {
            return self::$currentTenant->id;
        }

        if (Auth::check() && !empty(Auth::user()->tenant_id)) {
            return (int) Auth::user()->tenant_id;
        }

        return self::current()?->id ?? 1;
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

        $host = $request->getHost();
        $subdomain = explode('.', $host)[0];

        $tenantByDomain = Tenant::where('is_active', true)
            ->where(function ($query) use ($host, $subdomain) {
                $query->where('custom_domain', $host)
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