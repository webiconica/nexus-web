<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;

class BillingConfigService
{
    protected const CACHE_KEY = 'platform_billing_methods_config';

    public static function plans(bool $includeInternal = false): array
    {
        $plans = config('plans', []);

        if (!$includeInternal) {
            unset($plans['internal']);
        }

        return $plans;
    }

    public static function plan(?string $planCode): array
    {
        $plans = config('plans', []);

        return $plans[$planCode] ?? $plans['ia_mensual'];
    }

    /**
     * Devuelve los interruptores globales y por plan desde settings del Tenant #1.
     */
    public static function settings(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHours(6), function () {
            $rows = Setting::withoutGlobalScope('tenant')
                ->where('tenant_id', 1)
                ->whereIn('key', [
                    'billing_stripe_enabled',
                    'billing_manual_enabled',
                    'billing_plan_methods',
                ])
                ->pluck('value', 'key');

            $decodedPlans = json_decode((string) ($rows['billing_plan_methods'] ?? '{}'), true);
            $planMethods  = is_array($decodedPlans) ? $decodedPlans : [];

            foreach (array_keys(self::plans()) as $code) {
                $planMethods[$code] = [
                    'stripe' => (bool) ($planMethods[$code]['stripe'] ?? true),
                    'manual' => (bool) ($planMethods[$code]['manual'] ?? true),
                ];
            }

            return [
                'stripe_enabled' => ($rows['billing_stripe_enabled'] ?? '1') === '1',
                'manual_enabled' => ($rows['billing_manual_enabled'] ?? '1') === '1',
                'plans'          => $planMethods,
            ];
        });
    }

    /**
     * Evalúa si Stripe está habilitado combinando: override del tenant > switch global > switch del plan.
     */
    public static function isStripeEnabled(?string $planCode = null, ?Tenant $tenant = null): bool
    {
        if ($tenant && $tenant->allow_stripe_billing !== null) {
            return (bool) $tenant->allow_stripe_billing;
        }

        $cfg = self::settings();
        if (!$cfg['stripe_enabled']) {
            return false;
        }

        if ($planCode !== null && isset($cfg['plans'][$planCode])) {
            return (bool) $cfg['plans'][$planCode]['stripe'];
        }

        return true;
    }

    /**
     * Evalúa si el cobro manual está habilitado combinando: override del tenant > switch global > switch del plan.
     */
    public static function isManualEnabled(?string $planCode = null, ?Tenant $tenant = null): bool
    {
        if ($tenant && $tenant->allow_manual_billing !== null) {
            return (bool) $tenant->allow_manual_billing;
        }

        $cfg = self::settings();
        if (!$cfg['manual_enabled']) {
            return false;
        }

        if ($planCode !== null && isset($cfg['plans'][$planCode])) {
            return (bool) $cfg['plans'][$planCode]['manual'];
        }

        return true;
    }

    /**
     * Guarda cambios desde el panel Super Admin y limpia caché al instante.
     */
    public static function saveSettings(bool $stripeEnabled, bool $manualEnabled, array $planMethods): void
    {
        $normalized = [];
        foreach (array_keys(self::plans()) as $code) {
            $normalized[$code] = [
                'stripe' => (bool) ($planMethods[$code]['stripe'] ?? false),
                'manual' => (bool) ($planMethods[$code]['manual'] ?? false),
            ];
        }

        $payload = [
            'billing_stripe_enabled' => $stripeEnabled ? '1' : '0',
            'billing_manual_enabled' => $manualEnabled ? '1' : '0',
            'billing_plan_methods'   => json_encode($normalized),
        ];

        foreach ($payload as $key => $value) {
            Setting::withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => 1, 'key' => $key],
                ['value' => $value, 'type' => 'text']
            );
        }

        self::forgetCache();
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Devuelve los datos bancarios SPEI y canales para envío de comprobante.
     */
    public static function speiDetails(): array
    {
        $cfg = (array) config('services.manual_billing', []);

        $whatsapp = preg_replace('/\D+/', '', (string) ($cfg['whatsapp'] ?? ''));
        $email    = trim((string) ($cfg['email'] ?? ''));

        if ($whatsapp === '' || $email === '') {
            $ownerSettings = Setting::withoutGlobalScope('tenant')
                ->where('tenant_id', 1)
                ->whereIn('key', ['whatsapp_number', 'contact_email'])
                ->pluck('value', 'key');

            if ($whatsapp === '') {
                $whatsapp = preg_replace('/\D+/', '', (string) ($ownerSettings['whatsapp_number'] ?? ''));
            }
            if ($email === '') {
                $email = trim((string) ($ownerSettings['contact_email'] ?? ''));
            }
        }

        return [
            'bank_name'   => trim((string) ($cfg['bank_name'] ?? '')),
            'beneficiary' => trim((string) ($cfg['beneficiary'] ?? '')),
            'clabe'       => preg_replace('/\s+/', '', (string) ($cfg['clabe'] ?? '')),
            'account'     => trim((string) ($cfg['account'] ?? '')),
            'whatsapp'    => $whatsapp,
            'email'       => $email,
            'notes'       => trim((string) ($cfg['notes'] ?? '')),
        ];
    }

    /**
     * Planes visibles y contratables directamente por el cliente ($350/mes y $3,500/año).
     */
    public static function selfServicePlans(): array
    {
        return array_filter(
            self::plans(false),
            fn (array $plan) => !empty($plan['self_service'])
        );
    }
    
}