<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\AiWalletService;
use Illuminate\Console\Command;

class GrantAnnualMonthlyAiCredits extends Command
{
    protected $signature   = 'tenants:grant-annual-monthly-credits';
    protected $description = 'Renueva los $50 MXN mensuales de IA a los tenants activos en Plan Anual';

    public function handle(AiWalletService $wallet): int
    {
        $tenants = Tenant::where('is_active', true)
            ->where('plan_code', 'ia_anual')
            ->where('billing_cycle', 'annual')
            ->where('subscription_status', 'active')
            ->where('ai_unlimited', false)
            ->whereNotNull('ai_cycle_renews_at')
            ->where('ai_cycle_renews_at', '<=', now())
            ->get();

        foreach ($tenants as $tenant) {
            $cycleKey = 'annual_cycle_' . $tenant->id . '_' . now()->format('Y_m');

            $wallet->resetMonthlyIncluded(
                $tenant,
                50.00,
                $cycleKey,
                'Renovación mensual de saldo IA incluido (Plan Anual)'
            );
        }

        $this->info("Créditos mensuales procesados para {$tenants->count()} tenants anuales.");
        return self::SUCCESS;
    }
}