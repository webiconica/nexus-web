<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiWalletTransaction;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AiWalletService;
use App\Services\BillingConfigService;
use App\Services\StripeBillingService;
use App\Services\TenantProvisioner;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function handle(Request $request, AiWalletService $wallet): Response
    {
        $payload   = $request->getContent();
        $sigHeader = (string) $request->header('Stripe-Signature', '');
        $secret    = (string) config('services.stripe.webhook_secret', '');

        if ($secret === '') {
            Log::error('Stripe Webhook: STRIPE_WEBHOOK_SECRET no configurado.');
            return response('Webhook secret missing', 500);
        }

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (UnexpectedValueException|SignatureVerificationException $e) {
            Log::warning('Stripe Webhook firma inválida: ' . $e->getMessage());
            return response('Invalid signature', 400);
        }

        try {
            match ($event->type) {
                'checkout.session.completed'    => $this->handleCheckoutCompleted($event->data->object, $wallet),
                'invoice.paid'                  => $this->handleInvoicePaid($event->data->object, $wallet),
                'invoice.payment_failed'        => $this->handleInvoicePaymentFailed($event->data->object),
                'customer.subscription.updated' => $this->handleSubscriptionUpdated($event->data->object),
                'customer.subscription.deleted' => $this->handleSubscriptionDeleted($event->data->object),
                default                         => null,
            };
        } catch (\Throwable $e) {
            Log::error("Stripe Webhook error ({$event->type}): " . $e->getMessage(), [
                'event_id' => $event->id ?? null,
            ]);
            return response('Webhook handler error', 500);
        }

        return response('OK', 200);
    }

    protected function handleCheckoutCompleted(object $session, AiWalletService $wallet): void
    {
        $metadata = (array) ($session->metadata ?? []);
        $tenantId = (int) ($metadata['tenant_id'] ?? 0);

        $tenant = $tenantId > 0
            ? Tenant::find($tenantId)
            : (!empty($session->customer) ? Tenant::where('stripe_customer_id', $session->customer)->first() : null);

        if (!$tenant) {
            Log::warning('Stripe checkout.session.completed sin tenant válido.', ['session_id' => $session->id ?? null]);
            return;
        }

        // 1. Compra única de Bolsa de IA (permitida en todos los planes)
        if (($session->mode ?? '') === 'payment' && ($metadata['type'] ?? '') === 'ai_topup') {
            if (($session->payment_status ?? '') !== 'paid') {
                return;
            }

            $packCode = (string) ($metadata['pack_code'] ?? '');
            $packs    = AiWalletService::topupPacks();
            $credit   = isset($packs[$packCode])
                ? (float) $packs[$packCode]['credit_mxn']
                : (float) ($metadata['credit_mxn'] ?? 0);

            if ($credit <= 0) {
                return;
            }

            $packName = $packs[$packCode]['name'] ?? ($metadata['pack_name'] ?? 'Bolsa de IA');

            $wallet->creditTopup(
                $tenant,
                $credit,
                (string) $session->id,
                AiWalletTransaction::TYPE_TOPUP_PURCHASE,
                "Recarga {$packName} (Stripe)"
            );

            return;
        }

        // 2. Nueva suscripción (con o sin mes de gracia según config/plans.php)
        if (($session->mode ?? '') === 'subscription') {
            $planCode     = StripeBillingService::normalizePlanCode($metadata['plan_code'] ?? $metadata['billing_cycle'] ?? $tenant->plan_code);
            $plan         = BillingConfigService::plan($planCode);
            $cycle        = (string) ($plan['billing_cycle'] ?? 'monthly');
            $trialDays    = (int) ($plan['trial_days'] ?? 0);
            $isTrialStart = ((int) ($session->amount_total ?? 0)) === 0 && $trialDays > 0;

            $updates = [
                'stripe_customer_id'     => $session->customer ?: $tenant->stripe_customer_id,
                'stripe_subscription_id' => $session->subscription ?: $tenant->stripe_subscription_id,
                'plan_code'              => $planCode,
                'billing_cycle'          => $cycle,
                'billing_mode'           => 'stripe',
                'subscription_status'    => $isTrialStart ? 'trialing' : 'active',
                'trial_ends_at'          => $isTrialStart ? now()->addDays($trialDays) : $tenant->trial_ends_at,
                'is_active'              => true,
            ];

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

            $trialGrant = (float) ($plan['trial_ai_grant_mxn'] ?? 0);
            if ($isTrialStart && $trialGrant > 0 && !$tenant->ai_trial_used) {
                $wallet->grantTrial($tenant, $trialGrant, 'trial_' . $session->id);
            }
        }
    }

    protected function handleInvoicePaid(object $invoice, AiWalletService $wallet): void
    {
        // Ignorar la factura de $0.00 al iniciar trial
        $amountPaid = (int) ($invoice->amount_paid ?? 0);
        if ($amountPaid <= 0) {
            return;
        }

        $tenant = $this->resolveTenantFromInvoice($invoice);
        if (!$tenant) {
            return;
        }

        $planCode  = $this->detectPlanCodeFromInvoice($invoice, $tenant);
        $plan      = BillingConfigService::plan($planCode);
        $cycle     = (string) ($plan['billing_cycle'] ?? $this->detectBillingCycleFromInvoice($invoice, $tenant));
        $periodEnd = $this->extractPeriodEnd($invoice, $cycle);

        $updates = [
            'stripe_customer_id'     => $invoice->customer ?: $tenant->stripe_customer_id,
            'stripe_subscription_id' => $invoice->subscription ?: $tenant->stripe_subscription_id,
            'plan_code'              => $planCode,
            'billing_cycle'          => $cycle,
            'billing_mode'           => 'stripe',
            'subscription_status'    => 'active',
            'subscription_ends_at'   => $periodEnd,
            'is_active'              => true,
        ];

        // Planes sin IA: conservar bolsas compradas, pero limpiar cupo mensual incluido
        if (empty($plan['includes_ai'])) {
            $updates['ai_included_balance_mxn'] = 0;
            $updates['ai_cycle_renews_at']      = null;
        }

        $tenant->update($updates);

        // Planes con IA: abonar mensual incluido y bono anual si corresponde
        $monthlyGrant = (float) ($plan['monthly_ai_grant_mxn'] ?? 0);
        if (!empty($plan['includes_ai']) && $monthlyGrant > 0) {
            $wallet->resetMonthlyIncluded(
                $tenant,
                $monthlyGrant,
                'inv_monthly_' . $invoice->id,
                $cycle === 'annual'
                    ? "Saldo mensual IA incluido — Mes 1 {$plan['name']}"
                    : "Renovación mensual de saldo IA incluido ($" . number_format($monthlyGrant, 0) . " MXN)"
            );
        }

        $annualBonus = (float) ($plan['annual_ai_bonus_mxn'] ?? 0);
        if (!empty($plan['includes_ai']) && $annualBonus > 0 && !$tenant->annual_bonus_granted) {
            $wallet->creditTopup(
                $tenant,
                $annualBonus,
                'inv_annual_bonus_' . $invoice->id,
                AiWalletTransaction::TYPE_BONUS,
                "Bono de bienvenida {$plan['name']} (+$" . number_format($annualBonus, 0) . " MXN que no caduca)"
            );
            $tenant->update(['annual_bonus_granted' => true]);
        }
    }

    protected function handleInvoicePaymentFailed(object $invoice): void
    {
        $tenant = $this->resolveTenantFromInvoice($invoice);
        if (!$tenant) {
            return;
        }

        $tenant->update([
            'subscription_status' => 'past_due',
        ]);

        $email = (string) ($invoice->customer_email ?: User::where('tenant_id', $tenant->id)->value('email'));
        if ($email === '') {
            return;
        }

        try {
            $billingUrl = route('admin.billing.index');
            $body = "Hola,\n\n"
                . "No pudimos procesar el pago de renovación para tu sitio «{$tenant->name}».\n"
                . "Tu sitio y CRM siguen activos mientras realizamos reintentos automáticos en los próximos días.\n\n"
                . "Actualiza tu tarjeta aquí para evitar interrupciones:\n{$billingUrl}\n\n"
                . "Equipo Webicónica";

            Mail::raw($body, function ($msg) use ($email, $tenant) {
                $msg->to($email)->subject("Aviso de pago pendiente — {$tenant->name}");
            });
        } catch (\Throwable $e) {
            Log::warning("No se pudo enviar correo payment_failed a {$email}: " . $e->getMessage());
        }
    }

    protected function handleSubscriptionUpdated(object $subscription): void
    {
        $tenant = Tenant::where('stripe_subscription_id', $subscription->id)
            ->orWhere('stripe_customer_id', $subscription->customer)
            ->first();

        if (!$tenant || $tenant->id === 1) {
            return;
        }

        $priceId  = $subscription->items->data[0]->price->id ?? null;
        $planCode = StripeBillingService::resolvePlanCodeFromPriceId($priceId)
            ?? ($subscription->metadata->plan_code ?? null)
            ?? $tenant->plan_code;

        $plan     = BillingConfigService::plan($planCode);
        $interval = $subscription->items->data[0]->price->recurring->interval ?? null;
        $cycle    = $plan['billing_cycle']
            ?? ($interval === 'year' ? 'annual' : ($interval === 'month' ? 'monthly' : $tenant->billing_cycle));

        $updates = [
            'stripe_subscription_id' => $subscription->id,
            'plan_code'              => $planCode,
            'billing_cycle'          => $cycle,
            'billing_mode'           => 'stripe',
            'subscription_status'    => (string) ($subscription->status ?? $tenant->subscription_status),
        ];

        if (empty($plan['includes_ai'])) {
            $updates['ai_included_balance_mxn'] = 0;
            $updates['ai_cycle_renews_at']      = null;
        }

        if (!empty($subscription->current_period_end)) {
            $updates['subscription_ends_at'] = Carbon::createFromTimestamp((int) $subscription->current_period_end);
        }
        if (!empty($subscription->trial_end)) {
            $updates['trial_ends_at'] = Carbon::createFromTimestamp((int) $subscription->trial_end);
        }

        if (in_array($subscription->status ?? '', ['active', 'trialing'], true)) {
            $updates['is_active'] = true;
        }

        $tenant->update($updates);
    }

    protected function handleSubscriptionDeleted(object $subscription): void
    {
        $tenant = Tenant::where('stripe_subscription_id', $subscription->id)
            ->orWhere('stripe_customer_id', $subscription->customer)
            ->first();

        if (!$tenant || $tenant->id === 1) {
            return;
        }

        // No suspender si el Super Admin migró al cliente manualmente a cobro manual activo
        if ($tenant->billing_mode === 'manual' && $tenant->subscription_ends_at?->isFuture()) {
            $tenant->update(['stripe_subscription_id' => null]);
            return;
        }

        $tenant->update([
            'subscription_status' => 'canceled',
            'is_active'           => false,
        ]);
    }

    protected function resolveTenantFromInvoice(object $invoice): ?Tenant
    {
        if (!empty($invoice->subscription)) {
            $bySub = Tenant::where('stripe_subscription_id', $invoice->subscription)->first();
            if ($bySub) {
                return $bySub;
            }
        }

        if (!empty($invoice->customer)) {
            return Tenant::where('stripe_customer_id', $invoice->customer)->first();
        }

        return null;
    }

    protected function detectPlanCodeFromInvoice(object $invoice, Tenant $tenant): string
    {
        $line    = $invoice->lines->data[0] ?? null;
        $priceId = $line->price->id ?? $line->pricing->price_details->price ?? null;

        $byPrice = StripeBillingService::resolvePlanCodeFromPriceId($priceId);
        if ($byPrice) {
            return $byPrice;
        }

        $metaPlan = $line->metadata->plan_code
            ?? $invoice->subscription_details->metadata->plan_code
            ?? null;

        if (!empty($metaPlan)) {
            return StripeBillingService::normalizePlanCode($metaPlan);
        }

        return $tenant->plan_code ?: 'ia_mensual';
    }

    protected function detectBillingCycleFromInvoice(object $invoice, Tenant $tenant): string
    {
        $line     = $invoice->lines->data[0] ?? null;
        $interval = $line->price->recurring->interval ?? $line->plan->interval ?? null;

        if ($interval === 'year') {
            return 'annual';
        }
        if ($interval === 'month') {
            return 'monthly';
        }

        return $tenant->billing_cycle ?: 'monthly';
    }

    protected function extractPeriodEnd(object $invoice, string $cycle): Carbon
    {
        $endTs = $invoice->lines->data[0]->period->end ?? null;

        if ($endTs) {
            return Carbon::createFromTimestamp((int) $endTs);
        }

        return $cycle === 'annual' ? now()->addYear() : now()->addMonth();
    }
}