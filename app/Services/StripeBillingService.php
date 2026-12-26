<?php

namespace App\Services;

use App\Models\AiWalletTransaction;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use InvalidArgumentException;
use Stripe\BillingPortal\Session as PortalSession;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\StripeClient;

class StripeBillingService
{
    protected StripeClient $stripe;

    public function __construct()
    {
        $secret = (string) config('services.stripe.secret');
        if ($secret === '') {
            throw new InvalidArgumentException('Falta configurar STRIPE_SECRET en .env.');
        }

        $this->stripe = new StripeClient($secret);
    }

    public function client(): StripeClient
    {
        return $this->stripe;
    }

    /**
     * Normaliza alias heredados (monthly/annual/mensual/anual) a un plan_code oficial.
     */
    public static function normalizePlanCode(?string $raw): string
    {
        $key = strtolower(trim((string) $raw));

        return match ($key) {
            'presencia_anual', 'presencia' => 'presencia_anual',
            'comercial_anual', 'comercial' => 'comercial_anual',
            'ia_anual', 'annual', 'anual'  => 'ia_anual',
            default                        => 'ia_mensual',
        };
    }

    /**
     * Determina el plan_code correspondiente a un Price ID de Stripe.
     */
    public static function resolvePlanCodeFromPriceId(?string $priceId): ?string
    {
        if (empty($priceId)) {
            return null;
        }

        foreach (BillingConfigService::plans() as $code => $plan) {
            $priceKey = $plan['stripe_price_key'] ?? null;
            if ($priceKey && config("services.stripe.prices.{$priceKey}") === $priceId) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Crea o devuelve el Customer de Stripe vinculado al Tenant.
     */
    public function ensureCustomer(Tenant $tenant, ?string $email = null): string
    {
        if (!empty($tenant->stripe_customer_id)) {
            return $tenant->stripe_customer_id;
        }

        $customer = $this->stripe->customers->create([
            'name'     => $tenant->name,
            'email'    => $email,
            'metadata' => [
                'tenant_id'   => (string) $tenant->id,
                'tenant_slug' => (string) $tenant->slug,
            ],
        ]);

        $tenant->update(['stripe_customer_id' => $customer->id]);

        return $customer->id;
    }

    /**
     * Genera sesión de Stripe Checkout en modo subscription para cualquiera de los 4 planes.
     * Solo aplica periodo de prueba si el plan tiene trial_days > 0 y el tenant no ha usado trial.
     */
    public function createSubscriptionCheckout(
        Tenant $tenant,
        string $planInput,
        ?string $email,
        string $successUrl,
        string $cancelUrl
    ): CheckoutSession {
        $planCode = self::normalizePlanCode($planInput);
        $plan     = BillingConfigService::plan($planCode);

        if (!BillingConfigService::isStripeEnabled($planCode, $tenant)) {
            throw new InvalidArgumentException("El cobro automático con Stripe está deshabilitado para {$plan['name']}.");
        }

        $priceKey = (string) ($plan['stripe_price_key'] ?? '');
        $priceId  = $priceKey !== '' ? (string) config("services.stripe.prices.{$priceKey}") : '';

        if ($priceId === '') {
            throw new InvalidArgumentException("Falta configurar el Price ID de Stripe para {$plan['name']}.");
        }

        $customerId = $this->ensureCustomer($tenant, $email);
        $cycle      = (string) ($plan['billing_cycle'] ?? 'monthly');
        $trialDays  = (int) ($plan['trial_days'] ?? 0);
        $applyTrial = $trialDays > 0 && !$tenant->ai_trial_used;

        $subscriptionData = [
            'metadata' => [
                'tenant_id'     => (string) $tenant->id,
                'plan_code'     => $planCode,
                'billing_cycle' => $cycle,
            ],
        ];

        if ($applyTrial) {
            $subscriptionData['trial_period_days'] = $trialDays;
        }

        return $this->stripe->checkout->sessions->create([
            'mode'                         => 'subscription',
            'customer'                     => $customerId,
            'allowed_payment_method_types' => ['card'],
            'line_items'                   => [[
                'price'    => $priceId,
                'quantity' => 1,
            ]],
            'subscription_data'            => $subscriptionData,
            'allow_promotion_codes'        => true,
            'metadata'                     => [
                'type'          => 'subscription',
                'tenant_id'     => (string) $tenant->id,
                'plan_code'     => $planCode,
                'billing_cycle' => $cycle,
                'owner_email'   => (string) ($email ?? ''),
            ],
            'success_url'                  => $successUrl,
            'cancel_url'                   => $cancelUrl,
        ]);
    }

    /**
     * Genera sesión de Stripe Checkout en modo payment para Bolsas de Tokens IA.
     * Disponible para TODOS los planes (incluyendo los anuales sin IA).
     */
    public function createTopupCheckout(
        Tenant $tenant,
        string $packCode,
        ?string $email,
        string $successUrl,
        string $cancelUrl
    ): CheckoutSession {
        $packs = AiWalletService::topupPacks();
        if (!isset($packs[$packCode])) {
            throw new InvalidArgumentException("Bolsa de IA desconocida: {$packCode}");
        }

        $pack    = $packs[$packCode];
        $priceId = (string) config("services.stripe.prices.{$packCode}");

        if ($priceId === '') {
            throw new InvalidArgumentException("Falta configurar el Price ID de Stripe para la bolsa {$packCode}.");
        }

        $customerId = $this->ensureCustomer($tenant, $email);

        return $this->stripe->checkout->sessions->create([
            'mode'                         => 'payment',
            'customer'                     => $customerId,
            'allowed_payment_method_types' => ['card'],
            'line_items'                   => [[
                'price'    => $priceId,
                'quantity' => 1,
            ]],
            'metadata'                     => [
                'type'       => 'ai_topup',
                'tenant_id'  => (string) $tenant->id,
                'pack_code'  => $packCode,
                'pack_name'  => $pack['name'],
                'credit_mxn' => (string) $pack['credit_mxn'],
            ],
            'success_url'                  => $successUrl,
            'cancel_url'                   => $cancelUrl,
        ]);
    }

    /**
     * Sincroniza de inmediato una sesión de Checkout al volver al panel (idempotente con el webhook).
     */
    public function syncCheckoutSession(string $sessionId, AiWalletService $wallet): void
    {
        $session  = $this->stripe->checkout->sessions->retrieve($sessionId, [
            'expand' => ['subscription', 'line_items.data.price'],
        ]);

        $metadata = (array) ($session->metadata ?? []);
        $tenantId = (int) ($metadata['tenant_id'] ?? 0);

        $tenant = $tenantId > 0
            ? Tenant::find($tenantId)
            : (!empty($session->customer) ? Tenant::where('stripe_customer_id', $session->customer)->first() : null);

        if (!$tenant) {
            return;
        }

        // 1. Recarga única de Bolsa IA
        if (($session->mode ?? '') === 'payment' && ($metadata['type'] ?? '') === 'ai_topup') {
            if (($session->payment_status ?? '') !== 'paid') {
                return;
            }

            $packCode = (string) ($metadata['pack_code'] ?? '');
            $packs    = AiWalletService::topupPacks();
            $credit   = isset($packs[$packCode])
                ? (float) $packs[$packCode]['credit_mxn']
                : (float) ($metadata['credit_mxn'] ?? 0);

            if ($credit > 0) {
                $packName = $packs[$packCode]['name'] ?? ($metadata['pack_name'] ?? 'Bolsa de IA');
                $wallet->creditTopup(
                    $tenant,
                    $credit,
                    (string) $session->id,
                    AiWalletTransaction::TYPE_TOPUP_PURCHASE,
                    "Recarga {$packName} (Stripe)"
                );
            }

            return;
        }

        // 2. Activación inmediata de suscripción
        if (($session->mode ?? '') === 'subscription' && ($session->status ?? '') === 'complete') {
            $priceId  = $session->line_items->data[0]->price->id ?? null;
            $planCode = self::resolvePlanCodeFromPriceId($priceId)
                ?? self::normalizePlanCode($metadata['plan_code'] ?? $metadata['billing_cycle'] ?? $tenant->plan_code);

            $plan         = BillingConfigService::plan($planCode);
            $cycle        = (string) ($plan['billing_cycle'] ?? 'monthly');
            $subObj       = is_object($session->subscription ?? null) ? $session->subscription : null;
            $subId        = $subObj ? $subObj->id : (string) ($session->subscription ?? $tenant->stripe_subscription_id);
            $isTrialStart = ((int) ($session->amount_total ?? 0)) === 0 && ((int) ($plan['trial_days'] ?? 0)) > 0;

            $updates = [
                'stripe_customer_id'     => $session->customer ?: $tenant->stripe_customer_id,
                'stripe_subscription_id' => $subId ?: $tenant->stripe_subscription_id,
                'plan_code'              => $planCode,
                'billing_cycle'          => $cycle,
                'billing_mode'           => 'stripe',
                'subscription_status'    => $isTrialStart ? 'trialing' : 'active',
                'is_active'              => true,
            ];

            if ($isTrialStart) {
                $updates['trial_ends_at'] = !empty($subObj->trial_end)
                    ? Carbon::createFromTimestamp((int) $subObj->trial_end)
                    : now()->addDays((int) $plan['trial_days']);
            } elseif (!empty($subObj->current_period_end)) {
                $updates['subscription_ends_at'] = Carbon::createFromTimestamp((int) $subObj->current_period_end);
            } else {
                $updates['subscription_ends_at'] = $cycle === 'annual' ? now()->addYear() : now()->addMonth();
            }

            if (empty($plan['includes_ai'])) {
                $updates['ai_included_balance_mxn'] = 0;
                $updates['ai_cycle_renews_at']      = null;
            }

            $tenant->update($updates);

            $alreadyProvisioned = Page::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->exists();

            if (!$alreadyProvisioned) {
                $ownerEmail = trim((string) ($metadata['owner_email'] ?? ''));
                if ($ownerEmail === '') {
                    $ownerEmail = (string) User::where('tenant_id', $tenant->id)->value('email');
                }
                TenantProvisioner::provision($tenant, $ownerEmail ?: 'contacto@webiconica.com');
            }

            // Abonar saldo de prueba solo si el plan incluye trial IA
            $trialGrant = (float) ($plan['trial_ai_grant_mxn'] ?? 0);
            if ($isTrialStart && $trialGrant > 0 && !$tenant->ai_trial_used) {
                $wallet->grantTrial($tenant, $trialGrant, 'trial_' . $session->id);
            }
        }
    }

    /**
     * Genera sesión del Portal de Facturación de Stripe (autoservicio del cliente).
     */
    public function createPortalSession(Tenant $tenant, string $returnUrl, ?string $email = null): PortalSession
    {
        $customerId = $this->ensureCustomer($tenant, $email);

        return $this->stripe->billingPortal->sessions->create([
            'customer'   => $customerId,
            'return_url' => $returnUrl,
        ]);
    }
}