<?php

namespace App\Services;

use App\Models\Tenant;
use InvalidArgumentException;
use Stripe\BillingPortal\Session as PortalSession;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\StripeClient;

use App\Models\AiWalletTransaction;
use App\Models\Page;

use App\Models\User;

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


    public function syncCheckoutSession(string $sessionId, AiWalletService $wallet): bool
{
    if (!str_starts_with($sessionId, 'cs_')) {
        return false;
    }

    $session  = $this->stripe->checkout->sessions->retrieve($sessionId, []);
    $metadata = $session->metadata ? $session->metadata->toArray() : [];
    $tenantId = (int) ($metadata['tenant_id'] ?? 0);

    $tenant = $tenantId > 0
        ? Tenant::find($tenantId)
        : (!empty($session->customer) ? Tenant::where('stripe_customer_id', $session->customer)->first() : null);

    if (!$tenant) {
        return false;
    }

    if ($session->mode === 'payment' && ($metadata['type'] ?? '') === 'ai_topup' && $session->payment_status === 'paid') {
        $packCode = (string) ($metadata['pack_code'] ?? '');
        $packs    = AiWalletService::topupPacks();
        $credit   = isset($packs[$packCode]) ? (float) $packs[$packCode]['credit_mxn'] : (float) ($metadata['credit_mxn'] ?? 0);

        if ($credit > 0) {
            $packName = $packs[$packCode]['name'] ?? ($metadata['pack_name'] ?? 'Bolsa de IA');
            $wallet->creditTopup($tenant, $credit, (string) $session->id, AiWalletTransaction::TYPE_TOPUP_PURCHASE, "Recarga {$packName} (Stripe)");
        }
        return true;
    }

    if ($session->mode === 'subscription' && $session->status === 'complete') {
        $cycle        = ($metadata['billing_cycle'] ?? 'monthly') === 'annual' ? 'annual' : 'monthly';
        $isTrialStart = ((int) ($session->amount_total ?? 0)) === 0;

        $tenant->update([
            'stripe_customer_id'     => $session->customer ?: $tenant->stripe_customer_id,
            'stripe_subscription_id' => $session->subscription ?: $tenant->stripe_subscription_id,
            'billing_cycle'          => $cycle,
            'subscription_status'    => $isTrialStart ? 'trialing' : 'active',
            'trial_ends_at'          => $isTrialStart ? now()->addDays(30) : $tenant->trial_ends_at,
            'is_active'              => true,
        ]);

        if (!Page::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->exists()) {
            $ownerEmail = trim((string) ($metadata['owner_email'] ?? '')) ?: (string) User::where('tenant_id', $tenant->id)->value('email');
            TenantProvisioner::provision($tenant, $ownerEmail ?: 'contacto@webiconica.com');
        }

        if ($isTrialStart && !$tenant->ai_trial_used) {
            $wallet->grantTrial($tenant, 10.00, 'trial_' . $session->id);
        }
        return true;
    }

    return false;
}

    public function client(): StripeClient
    {
        return $this->stripe;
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
     * Genera sesión de Stripe Checkout en modo subscription.
     * Aplica 30 días de prueba ($0 hoy) solo si el tenant aún no usó su mes de gracia.
     */
    public function createSubscriptionCheckout(
        Tenant $tenant,
        string $cycle,
        ?string $email,
        string $successUrl,
        string $cancelUrl
    ): CheckoutSession {
        $normalizedCycle = in_array($cycle, ['annual', 'anual'], true) ? 'annual' : 'monthly';
        $priceId = (string) config("services.stripe.prices.{$normalizedCycle}");

        if ($priceId === '') {
            throw new InvalidArgumentException("Falta configurar el Price ID de Stripe para el plan {$normalizedCycle}.");
        }

        $customerId = $this->ensureCustomer($tenant, $email);
        $applyTrial = !$tenant->ai_trial_used;

        $subscriptionData = [
            'metadata' => [
                'tenant_id'     => (string) $tenant->id,
                'billing_cycle' => $normalizedCycle,
            ],
        ];

        if ($applyTrial) {
            $subscriptionData['trial_period_days'] = 30;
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
                'billing_cycle' => $normalizedCycle,
                'owner_email'   => (string) ($email ?? ''),
            ],
            'success_url'                  => $successUrl,
            'cancel_url'                   => $cancelUrl,
        ]);
    }

    /**
     * Genera sesión de Stripe Checkout en modo payment para Bolsas de Tokens IA.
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