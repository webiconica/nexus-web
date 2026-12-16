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

        if (Auth::check()) {
            $user = Auth::user();
            $targetId = self::resolveAuthenticatedTenantId($user);

            if ($targetId > 0) {
                if (self::$resolvedAuthTenantId !== $targetId) {
                    self::$resolvedAuthTenant = Tenant::find($targetId);
                    self::$resolvedAuthTenantId = $targetId;
                }

                if (self::$resolvedAuthTenant) {
                    return self::$resolvedAuthTenant;
                }
            }
        }

        // Fallback público sin congelar $currentTenant
        return Tenant::find(1);
    }

    public static function id(): int
    {
        if (self::$currentTenant !== null) {
            return self::$currentTenant->id;
        }

        if (Auth::check()) {
            $targetId = self::resolveAuthenticatedTenantId(Auth::user());
            if ($targetId > 0) {
                return $targetId;
            }
        }

        return self::current()?->id ?? 1;
    }

    protected static function resolveAuthenticatedTenantId($user): int
    {
        if (app()->bound('session') && session()->isStarted()) {
            $sessionTenantId = (int) session('active_tenant_id', 0);

            if ($sessionTenantId > 0 && $user->canAccessTenant($sessionTenantId)) {
                return $sessionTenantId;
            }
        }

        return (int) ($user->tenant_id ?? 0);
    }

    /**
     * Resuelve el tenant desde una petición pública (API Key, token de widget o dominio).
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