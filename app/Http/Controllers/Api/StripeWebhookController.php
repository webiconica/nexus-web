<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiWalletTransaction;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AiWalletService;
use App\Services\TenantProvisioner;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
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

        // 1. Compra única de Bolsa de IA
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

        // 2. Nueva suscripción (incluyendo Mes de Gracia de 30 días)
        if (($session->mode ?? '') === 'subscription') {
            $cycle = ($metadata['billing_cycle'] ?? 'monthly') === 'annual' ? 'annual' : 'monthly';
            $isTrialStart = ((int) ($session->amount_total ?? 0)) === 0;

            $tenant->update([
                'stripe_customer_id'     => $session->customer ?: $tenant->stripe_customer_id,
                'stripe_subscription_id' => $session->subscription ?: $tenant->stripe_subscription_id,
                'billing_cycle'          => $cycle,
                'subscription_status'    => $isTrialStart ? 'trialing' : 'active',
                'trial_ends_at'          => $isTrialStart ? now()->addDays(30) : $tenant->trial_ends_at,
                'is_active'              => true,
            ]);

            // Aprovisionar portada, menú y ajustes solo si el tenant aún no tiene páginas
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

            // Abonar los $10.00 MXN del mes de gracia de forma idempotente (una sola vez por tenant)
            if ($isTrialStart && !$tenant->ai_trial_used) {
                $wallet->grantTrial($tenant, 10.00, 'trial_' . $session->id);
            }
        }
    }

    protected function handleInvoicePaid(object $invoice, AiWalletService $wallet): void
    {
        // Ignorar la factura de $0.00 que Stripe emite al arrancar el trial de 30 días
        $amountPaid = (int) ($invoice->amount_paid ?? 0);
        if ($amountPaid <= 0) {
            return;
        }

        $tenant = $this->resolveTenantFromInvoice($invoice);
        if (!$tenant) {
            return;
        }

        $cycle     = $this->detectBillingCycleFromInvoice($invoice, $tenant);
        $periodEnd = $this->extractPeriodEnd($invoice);

        $tenant->update([
            'stripe_customer_id'     => $invoice->customer ?: $tenant->stripe_customer_id,
            'stripe_subscription_id' => $invoice->subscription ?: $tenant->stripe_subscription_id,
            'billing_cycle'          => $cycle,
            'subscription_status'    => 'active',
            'subscription_ends_at'   => $periodEnd,
            'is_active'              => true,
        ]);

        // Restablecer los $50.00 MXN mensuales incluidos (idempotente por ID de factura)
        $wallet->resetMonthlyIncluded(
            $tenant,
            50.00,
            'inv_monthly_' . $invoice->id,
            $cycle === 'annual'
                ? 'Saldo mensual IA incluido — Mes 1 Plan Anual'
                : 'Renovación mensual de saldo IA incluido ($50 MXN)'
        );

        // Bono de bienvenida único de $150.00 MXN al pagarse el Plan Anual
        if ($cycle === 'annual' && !$tenant->annual_bonus_granted) {
            $wallet->creditTopup(
                $tenant,
                150.00,
                'inv_annual_bonus_' . $invoice->id,
                AiWalletTransaction::TYPE_BONUS,
                'Bono de bienvenida Plan Anual (+$150 MXN que no caduca)'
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

        // No suspender de inmediato: permitir los reintentos automáticos (Stripe Smart Retries)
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

        $interval = $subscription->items->data[0]->price->recurring->interval ?? null;
        $cycle    = $interval === 'year' ? 'annual' : ($interval === 'month' ? 'monthly' : $tenant->billing_cycle);

        $updates = [
            'stripe_subscription_id' => $subscription->id,
            'billing_cycle'          => $cycle,
            'subscription_status'    => (string) ($subscription->status ?? $tenant->subscription_status),
        ];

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

    protected function extractPeriodEnd(object $invoice): Carbon
    {
        $endTs = $invoice->lines->data[0]->period->end ?? null;

        return $endTs
            ? Carbon::createFromTimestamp((int) $endTs)
            : now()->addMonth();
    }
}