<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantModule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class ModuleManager
{
    public static function cacheKey(int $tenantId): string
    {
        return "tenant_modules_map_{$tenantId}";
    }

    public static function clearCache(int $tenantId): void
    {
        Cache::forget(self::cacheKey($tenantId));
    }

    /**
     * Devuelve el mapa de registros de tenant_modules cacheado por tenant.
     */
    public static function getTenantMap(?Tenant $tenant = null): array
    {
        $tenant ??= TenantContext::current();

        if (!$tenant || !Schema::hasTable('tenant_modules')) {
            return [];
        }

        return Cache::remember(self::cacheKey($tenant->id), 60 * 60 * 12, function () use ($tenant) {
            return TenantModule::where('tenant_id', $tenant->id)
                ->get()
                ->keyBy('module_key')
                ->map(fn (TenantModule $m) => [
                    'is_enabled'   => $m->is_enabled,
                    'is_purchased' => $m->is_purchased,
                    'settings'     => $m->settings ?? [],
                ])
                ->toArray();
        });
    }

    /**
     * Determina si un módulo está activo y visible para el tenant actual.
     */
    public static function isEnabled(string $moduleKey, ?Tenant $tenant = null): bool
    {
        $config = config("modules.{$moduleKey}");
        if (!$config) {
            return false;
        }

        $tenant ??= TenantContext::current();
        if (!$tenant) {
            return false;
        }

        // Si el sitio está en modo Solo Chat + CRM, ocultar Blog y Catálogo
        if ($tenant->crm_only_mode && in_array($moduleKey, ['blog', 'catalog'], true)) {
            return false;
        }

        $map = self::getTenantMap($tenant);
        $record = $map[$moduleKey] ?? null;

        // Add-ons de pago: requieren licencia (is_purchased) y estar encendidos
        if (($config['type'] ?? 'core') === 'addon') {
            return (bool) ($record['is_purchased'] ?? false) && (bool) ($record['is_enabled'] ?? false);
        }

        // Módulos base: validar permiso del plan (excepto Tenant #1 o si fue comprado aparte)
        $planFeature = $config['plan_feature'] ?? null;
        $isPurchasedSeparately = (bool) ($record['is_purchased'] ?? false);

        if (
            $planFeature
            && $tenant->id !== 1
            && !$isPurchasedSeparately
            && method_exists($tenant, 'hasPlanFeature')
            && !$tenant->hasPlanFeature($planFeature)
        ) {
            return false;
        }

        if ($record !== null) {
            return (bool) $record['is_enabled'];
        }

        return (bool) ($config['default_enabled'] ?? true);
    }

    /**
     * Lista completa de módulos con su estado calculado para la vista /admin/modulos.
     */
    public static function listForTenant(Tenant $tenant): array
    {
        $all = config('modules', []);
        $map = self::getTenantMap($tenant);
        $core = [];
        $addons = [];

        foreach ($all as $key => $meta) {
            $record = $map[$key] ?? null;
            $type = $meta['type'] ?? 'core';
            $planFeature = $meta['plan_feature'] ?? null;

            $lockedByPlan = false;
            if (
                $type === 'core'
                && $planFeature
                && $tenant->id !== 1
                && !($record['is_purchased'] ?? false)
                && method_exists($tenant, 'hasPlanFeature')
                && !$tenant->hasPlanFeature($planFeature)
            ) {
                $lockedByPlan = true;
            }

            $item = array_merge($meta, [
                'key'            => $key,
                'is_enabled'     => self::isEnabled($key, $tenant),
                'is_purchased'   => (bool) ($record['is_purchased'] ?? false),
                'locked_by_plan' => $lockedByPlan,
            ]);

            if ($type === 'addon') {
                $addons[$key] = $item;
            } else {
                $core[$key] = $item;
            }
        }

        return compact('core', 'addons');
    }

    /**
     * Enciende u oculta un módulo para el tenant.
     */
    public static function setEnabled(Tenant $tenant, string $moduleKey, bool $enabled): void
    {
        $config = config("modules.{$moduleKey}");
        if (!$config) {
            return;
        }

        $module = TenantModule::firstOrNew([
            'tenant_id'  => $tenant->id,
            'module_key' => $moduleKey,
        ]);

        $module->is_enabled = $enabled;
        if ($enabled && !$module->activated_at) {
            $module->activated_at = now();
        }
        $module->save();

        self::clearCache($tenant->id);
    }

    /**
     * Otorga o revoca la licencia de un Add-on (Super Admin o Webhook de Stripe).
     */
    public static function setPurchased(Tenant $tenant, string $moduleKey, bool $purchased, ?string $stripeItemId = null): void
    {
        $module = TenantModule::firstOrNew([
            'tenant_id'  => $tenant->id,
            'module_key' => $moduleKey,
        ]);

        $module->is_purchased = $purchased;
        $module->is_enabled = $purchased;
        if ($stripeItemId !== null) {
            $module->stripe_subscription_item_id = $stripeItemId;
        }
        if ($purchased) {
            $module->activated_at = now();
        }
        $module->save();

        self::clearCache($tenant->id);
    }
}