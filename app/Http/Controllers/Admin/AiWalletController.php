<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiWalletTransaction;
use App\Services\AiWalletService;
use App\Services\GeminiService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AiWalletController extends Controller
{
    public function index(
        \Illuminate\Http\Request $request,
        \App\Services\StripeBillingService $billing,
        AiWalletService $wallet
    ): View {
        if ($request->filled('session_id')) {
            try {
                $billing->syncCheckoutSession((string) $request->query('session_id'), $wallet);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Sync checkout topup: ' . $e->getMessage());
            }
        }
    
        $tenant  = TenantContext::current();
        $summary = GeminiService::getUsageSummary();
        $packs   = AiWalletService::topupPacks();

        // Consumo de los últimos 30 días agrupado por módulo
        $usageByModule = AiWalletTransaction::where('type', AiWalletTransaction::TYPE_USAGE_DEBIT)
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('module, ABS(SUM(amount_mxn)) as total_mxn, SUM(tokens_used) as total_tokens, COUNT(*) as calls')
            ->groupBy('module')
            ->orderByDesc('total_mxn')
            ->get();

        $transactions = AiWalletTransaction::latest('id')->paginate(20);

        return view('admin.ai-wallet.index', compact(
            'tenant',
            'summary',
            'packs',
            'usageByModule',
            'transactions'
        ));
    }

    /**
     * En Bloque B conectaremos este método a Stripe Checkout en modo payment.
     */
    public function checkout(
        \Illuminate\Http\Request $request,
        string $pack,
        \App\Services\StripeBillingService $billing
    ): RedirectResponse {
        $packs = AiWalletService::topupPacks();
        $tenant = TenantContext::current();

        if (!isset($packs[$pack]) || !$tenant) {
            return back()->with('error', 'La bolsa seleccionada no es válida.');
        }

        try {
            $session = $billing->createTopupCheckout(
                $tenant,
                $pack,
                $request->user()?->email,
                route('admin.ai-wallet.index') . '?topup=success&session_id={CHECKOUT_SESSION_ID}',
                route('admin.ai-wallet.index', ['topup' => 'canceled'])
            );

            return redirect()->away($session->url);
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo iniciar el pago con Stripe: ' . $e->getMessage());
        }
    }
}