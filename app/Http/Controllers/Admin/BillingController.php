<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AiWalletService;
use App\Services\BillingConfigService;
use App\Services\StripeBillingService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request, StripeBillingService $billing, AiWalletService $wallet): View|RedirectResponse
    {
        if ($request->filled('session_id')) {
            try {
                $billing->syncCheckoutSession((string) $request->query('session_id'), $wallet);
                if ($current = TenantContext::current()) {
                    AiWalletService::forgetStatusCache($current->id);
                }
            } catch (\Throwable $e) {
                Log::warning('Sync checkout billing: ' . $e->getMessage());
            }
        }

        $tenant = TenantContext::current()?->fresh(['manualPayments']);

        if (!$tenant) {
            return redirect()
                ->route('admin.sites.index')
                ->with('error', 'Primero crea o selecciona un sitio web para administrar su suscripción y facturación.');
        }

        $user         = $request->user();
        $isSuperAdmin = $this->isSuperAdmin($user);
        $allPlans     = BillingConfigService::plans();

        if ($isSuperAdmin) {
            $plans = $allPlans;
        } else {
            // Clientes solo ven los planes de autoservicio ($350/mes y $3,500/año)
            $plans = BillingConfigService::selfServicePlans();

            // Si el Super Admin asignó expresamente $649 o $999 a este sitio, permitirle pagar/renovar solo ese plan asignado
            if (!empty($tenant->plan_code) && isset($allPlans[$tenant->plan_code]) && !isset($plans[$tenant->plan_code])) {
                $plans = [$tenant->plan_code => $allPlans[$tenant->plan_code]] + $plans;
            }
        }

        $billingConfig  = BillingConfigService::settings();
        $spei           = BillingConfigService::speiDetails();
        $manualPayments = $tenant->manualPayments()->limit(12)->get();

        return view('admin.billing.index', compact(
            'tenant',
            'plans',
            'billingConfig',
            'spei',
            'manualPayments'
        ));
    }

    public function subscribe(Request $request, string $plan, StripeBillingService $billing): RedirectResponse
    {
        $tenant = TenantContext::current();
        if (!$tenant || $tenant->id === 1) {
            return back()->with('error', 'Esta cuenta no requiere suscripción de Stripe.');
        }

        $planCode = StripeBillingService::normalizePlanCode($plan);
        if (!$this->canSelectPlan($request->user(), $tenant, $planCode)) {
            return back()->with('error', 'Ese plan solo puede ser asignado por un administrador. Elige el Plan IA Mensual ($350/mes) o el Plan IA Anual ($3,500/año).');
        }

        if (!$tenant->canUseStripeBilling($planCode)) {
            return back()->with('error', 'El pago automático con tarjeta no está habilitado para este plan. Usa la opción de pago manual (SPEI).');
        }

        try {
            $session = $billing->createSubscriptionCheckout(
                $tenant,
                $planCode,
                $request->user()?->email,
                route('admin.billing.index') . '?checkout=success&session_id={CHECKOUT_SESSION_ID}',
                route('admin.billing.index', ['checkout' => 'canceled'])
            );

            return redirect()->away($session->url);
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo abrir Stripe Checkout: ' . $e->getMessage());
        }
    }

    /**
     * Selecciona un plan para pago manual por SPEI y muestra las instrucciones de transferencia.
     */
    public function requestManual(Request $request, string $plan): RedirectResponse
    {
        $tenant = TenantContext::current();
        if (!$tenant || $tenant->id === 1) {
            return back()->with('error', 'Esta cuenta no requiere solicitud de pago manual.');
        }

        $planCode = StripeBillingService::normalizePlanCode($plan);
        if (!$this->canSelectPlan($request->user(), $tenant, $planCode)) {
            return back()->with('error', 'Ese plan solo puede ser asignado por un administrador. Elige el Plan IA Mensual ($350/mes) o el Plan IA Anual ($3,500/año).');
        }

        $planDef = BillingConfigService::plan($planCode);

        if (!$tenant->canUseManualBilling($planCode)) {
            return back()->with('error', "El pago manual por SPEI no está habilitado para {$planDef['name']}.");
        }

        $legacyPlan = match ($planCode) {
            'presencia_anual'               => 'emprendedor',
            'comercial_anual', 'ia_mensual' => 'negocio',
            default                         => 'pro',
        };

        $updates = [
            'plan'          => $legacyPlan,
            'plan_code'     => $planCode,
            'billing_cycle' => (string) ($planDef['billing_cycle'] ?? 'annual'),
            'billing_mode'  => 'manual',
        ];

        // Si aún no está activo, marcar explícitamente como pendiente de pago manual
        if (!in_array($tenant->subscription_status, ['active', 'trialing'], true)) {
            $updates['subscription_status'] = 'pending_manual';
        }

        $tenant->update($updates);
        AiWalletService::forgetStatusCache($tenant->id);

        // Notificar al Super Admin (Tenant #1)
        $adminEmail = Setting::withoutGlobalScope('tenant')
            ->where('tenant_id', 1)
            ->where('key', 'contact_email')
            ->value('value') ?: User::where('tenant_id', 1)->value('email');

        if (!empty($adminEmail)) {
            try {
                $user = $request->user();
                $body = "Solicitud de PAGO MANUAL (SPEI) desde /admin/facturacion:\n\n"
                    . "Negocio: {$tenant->name} (Tenant #{$tenant->id})\n"
                    . "Usuario: " . ($user?->name ?? 'Cliente') . " (" . ($user?->email ?? 'sin correo') . ")\n"
                    . "Plan solicitado: {$planDef['name']} — $" . number_format((float) $planDef['price_mxn'], 2) . " MXN\n"
                    . "Referencia sugerida: WEB-{$tenant->id}\n\n"
                    . "Al recibir el comprobante, activa el plan desde /admin/clientes con «+ Pago».";

                Mail::raw($body, function ($msg) use ($adminEmail, $tenant) {
                    $msg->to($adminEmail)->subject("Solicitud de pago SPEI — {$tenant->name}");
                });
            } catch (\Throwable $e) {
                Log::warning("No se pudo enviar aviso SPEI del Tenant {$tenant->id}: " . $e->getMessage());
            }
        }

        return redirect()
            ->route('admin.billing.index', ['manual_request' => '1'])
            ->with(
                'success',
                "Seleccionaste {$planDef['name']} ($" . number_format((float) $planDef['price_mxn'], 2) . " MXN) por SPEI. Realiza tu transferencia y envía tu comprobante abajo."
            );
    }

    public function portal(Request $request, StripeBillingService $billing): RedirectResponse
    {
        $tenant = TenantContext::current();
        if (!$tenant || !$tenant->stripe_customer_id) {
            return back()->with('error', 'Esta cuenta no tiene una suscripción vinculada a Stripe.');
        }

        try {
            $session = $billing->createPortalSession(
                $tenant,
                route('admin.billing.index'),
                $request->user()?->email
            );

            return redirect()->away($session->url);
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo abrir el Portal de Facturación: ' . $e->getMessage());
        }
    }

    /**
     * Verifica si el usuario puede contratar o solicitar el plan indicado.
     */
    protected function canSelectPlan(?User $user, Tenant $tenant, string $planCode): bool
    {
        $allPlans = BillingConfigService::plans();
        if (!isset($allPlans[$planCode])) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if (!empty($allPlans[$planCode]['self_service'])) {
            return true;
        }

        // Permitir únicamente pagar/renovar un plan restringido que el Super Admin ya asignó a este sitio
        return $tenant->plan_code === $planCode;
    }

    protected function isSuperAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return method_exists($user, 'isSuperAdmin')
            ? (bool) $user->isSuperAdmin()
            : $user->hasRole('Super Admin');
    }
}