<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StripeBillingService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request, StripeBillingService $billing, \App\Services\AiWalletService $wallet): View
{
    if ($request->filled('session_id')) {
        try {
            $billing->syncCheckoutSession((string) $request->query('session_id'), $wallet);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Sync checkout billing: ' . $e->getMessage());
        }
    }

    $tenant = TenantContext::current();

    return view('admin.billing.index', compact('tenant'));
}

public function subscribe(Request $request, string $plan, StripeBillingService $billing): RedirectResponse
{
    $tenant = TenantContext::current();
    if (!$tenant || $tenant->id === 1) {
        return back()->with('error', 'Esta cuenta interna no requiere suscripción de Stripe.');
    }

    if (!in_array($plan, ['monthly', 'annual', 'mensual', 'anual'], true)) {
        return back()->with('error', 'Plan seleccionado no válido.');
    }

    try {
        $session = $billing->createSubscriptionCheckout(
            $tenant,
            $plan,
            $request->user()?->email,
            route('admin.billing.index') . '?checkout=success&session_id={CHECKOUT_SESSION_ID}',
            route('admin.billing.index', ['checkout' => 'canceled'])
        );

        return redirect()->away($session->url);
    } catch (\Throwable $e) {
        return back()->with('error', 'No se pudo iniciar Stripe Checkout: ' . $e->getMessage());
    }
}

    public function portal(Request $request, StripeBillingService $billing): RedirectResponse
    {
        $tenant = TenantContext::current();
        if (!$tenant) {
            return back()->with('error', 'No se encontró el sitio activo.');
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
}