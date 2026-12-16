<?php

namespace App\Services;

use App\Models\AiWalletTransaction;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class AiWalletService
{
    /**
     * Catálogo oficial de Bolsas de IA (pago único, no caducan al cambiar de mes).
     */
    public static function topupPacks(): array
    {
        return [
            'impulso' => [
                'code'        => 'impulso',
                'name'        => 'Bolsa Impulso',
                'price_mxn'   => 100.00,
                'credit_mxn'  => 100.00,
                'bonus_mxn'   => 0.00,
                'badge'       => 'Ideal para arrancar',
                'description' => 'Recarga directa para ChatBot, redacción de páginas, blog y catálogo.',
            ],
            'crecimiento' => [
                'code'        => 'crecimiento',
                'name'        => 'Bolsa Crecimiento',
                'price_mxn'   => 250.00,
                'credit_mxn'  => 275.00,
                'bonus_mxn'   => 25.00,
                'badge'       => '+10% gratis ($25 MXN extra)',
                'description' => 'La favorita para negocios con campañas activas y blog automatizado.',
                'featured'    => true,
            ],
            'escala' => [
                'code'        => 'escala',
                'name'        => 'Bolsa Escala',
                'price_mxn'   => 500.00,
                'credit_mxn'  => 575.00,
                'bonus_mxn'   => 75.00,
                'badge'       => '+15% gratis ($75 MXN extra)',
                'description' => 'Máximo rendimiento para alto tráfico en ChatBot y catálogos extensos.',
            ],
        ];
    }

    /**
     * Verifica si el tenant tiene saldo utilizable (> $0.0000 MXN) o modo ilimitado.
     */
    /**
     * Verifica si el tenant tiene saldo suficiente (>= $minRequiredMxn) o modo ilimitado.
     */
    public function hasAvailableBalance(Tenant $tenant, float $minRequiredMxn = 0.0001): bool
    {
        if ($tenant->ai_unlimited) {
            return true;
        }

        $fresh = Tenant::whereKey($tenant->id)
            ->select(['ai_unlimited', 'ai_included_balance_mxn', 'ai_topup_balance_mxn'])
            ->first();

        if (!$fresh) {
            return false;
        }

        if ($fresh->ai_unlimited) {
            return true;
        }

        $total = (float) $fresh->ai_included_balance_mxn + (float) $fresh->ai_topup_balance_mxn;

        return $total >= $minRequiredMxn;
    }

    /**
     * Descuenta primero del saldo mensual incluido y el excedente de bolsas compradas.
     */
    public function debitUsage(
        Tenant $tenant,
        float $amountMxn,
        int $tokensUsed,
        string $module = 'general',
        ?string $model = null,
        ?string $description = null
    ): ?AiWalletTransaction {
        $charge = round(max(0, $amountMxn), 4);
        if ($charge <= 0 || $tenant->ai_unlimited) {
            return null;
        }

        return DB::transaction(function () use ($tenant, $charge, $tokensUsed, $module, $model, $description) {
            $locked = Tenant::whereKey($tenant->id)->lockForUpdate()->first();
            if (!$locked || $locked->ai_unlimited) {
                return null;
            }

            $included = (float) $locked->ai_included_balance_mxn;
            $topup    = (float) $locked->ai_topup_balance_mxn;

            $fromIncluded  = min($included, $charge);
            $remaining     = round($charge - $fromIncluded, 4);
            $fromTopup     = min($topup, $remaining);
            $actualDebited = round($fromIncluded + $fromTopup, 4);

            $newIncluded = round(max(0, $included - $fromIncluded), 4);
            $newTopup    = round(max(0, $topup - $fromTopup), 4);
            $balanceAfter = round($newIncluded + $newTopup, 4);

            $locked->update([
                'ai_included_balance_mxn' => $newIncluded,
                'ai_topup_balance_mxn'    => $newTopup,
            ]);

            // Mantener sincronizada la instancia en memoria de TenantContext
            $tenant->ai_included_balance_mxn = $newIncluded;
            $tenant->ai_topup_balance_mxn    = $newTopup;

            $bucket = ($fromIncluded > 0 && $fromTopup > 0)
                ? 'mixed'
                : ($fromTopup > 0 ? 'topup' : 'included');

            return AiWalletTransaction::withoutGlobalScope('tenant')->create([
                'tenant_id'         => $locked->id,
                'type'              => AiWalletTransaction::TYPE_USAGE_DEBIT,
                'bucket'            => $bucket,
                'amount_mxn'        => -$actualDebited,
                'balance_after_mxn' => $balanceAfter,
                'tokens_used'       => $tokensUsed,
                'module'            => $this->normalizeModule($module),
                'model'             => $model,
                'description'       => $description ?? "Consumo IA ({$module})",
            ]);
        });
    }

    /**
     * Abona crédito único del mes de gracia (ej. $10.00 MXN) de forma idempotente.
     */
    public function grantTrial(Tenant $tenant, float $amountMxn = 10.00, ?string $stripeSessionId = null): ?AiWalletTransaction
    {
        return DB::transaction(function () use ($tenant, $amountMxn, $stripeSessionId) {
            $locked = Tenant::whereKey($tenant->id)->lockForUpdate()->first();
            if (!$locked || $locked->ai_trial_used) {
                return null;
            }

            if ($stripeSessionId && $this->sessionAlreadyProcessed($stripeSessionId)) {
                return null;
            }

            $grant = round(max(0, $amountMxn), 4);
            $newIncluded = $grant;
            $balanceAfter = round($newIncluded + (float) $locked->ai_topup_balance_mxn, 4);

            $locked->update([
                'ai_included_balance_mxn' => $newIncluded,
                'ai_trial_used'           => true,
                'ai_cycle_renews_at'      => now()->addDays(30),
            ]);

            $tenant->refresh();

            return AiWalletTransaction::withoutGlobalScope('tenant')->create([
                'tenant_id'         => $locked->id,
                'type'              => AiWalletTransaction::TYPE_TRIAL_GRANT,
                'bucket'            => 'included',
                'amount_mxn'        => $grant,
                'balance_after_mxn' => $balanceAfter,
                'tokens_used'       => 0,
                'module'            => 'billing',
                'stripe_session_id' => $stripeSessionId,
                'description'       => 'Crédito de bienvenida — Prueba gratuita 30 días',
            ]);
        });
    }

    /**
     * Reinicia el saldo mensual incluido (ej. $50.00 MXN) sin tocar las bolsas acumuladas.
     */
    public function resetMonthlyIncluded(
        Tenant $tenant,
        float $amountMxn = 50.00,
        ?string $stripeSessionId = null,
        ?string $description = null
    ): ?AiWalletTransaction {
        return DB::transaction(function () use ($tenant, $amountMxn, $stripeSessionId, $description) {
            if ($stripeSessionId && $this->sessionAlreadyProcessed($stripeSessionId)) {
                return null;
            }

            $locked = Tenant::whereKey($tenant->id)->lockForUpdate()->first();
            if (!$locked) {
                return null;
            }

            $grant = round(max(0, $amountMxn), 4);
            $balanceAfter = round($grant + (float) $locked->ai_topup_balance_mxn, 4);

            $locked->update([
                'ai_included_balance_mxn' => $grant,
                'ai_cycle_renews_at'      => now()->addMonth(),
            ]);

            $tenant->refresh();

            return AiWalletTransaction::withoutGlobalScope('tenant')->create([
                'tenant_id'         => $locked->id,
                'type'              => AiWalletTransaction::TYPE_MONTHLY_GRANT,
                'bucket'            => 'included',
                'amount_mxn'        => $grant,
                'balance_after_mxn' => $balanceAfter,
                'tokens_used'       => 0,
                'module'            => 'billing',
                'stripe_session_id' => $stripeSessionId,
                'description'       => $description ?? 'Renovación mensual de saldo IA incluido',
            ]);
        });
    }

    /**
     * Abona una bolsa comprada o bono (no caduca) de forma idempotente por stripe_session_id.
     */
    public function creditTopup(
        Tenant $tenant,
        float $creditMxn,
        ?string $stripeSessionId = null,
        string $type = AiWalletTransaction::TYPE_TOPUP_PURCHASE,
        ?string $description = null
    ): ?AiWalletTransaction {
        return DB::transaction(function () use ($tenant, $creditMxn, $stripeSessionId, $type, $description) {
            if ($stripeSessionId && $this->sessionAlreadyProcessed($stripeSessionId)) {
                return null;
            }

            $locked = Tenant::whereKey($tenant->id)->lockForUpdate()->first();
            if (!$locked) {
                return null;
            }

            $credit = round(max(0, $creditMxn), 4);
            $newTopup = round((float) $locked->ai_topup_balance_mxn + $credit, 4);
            $balanceAfter = round((float) $locked->ai_included_balance_mxn + $newTopup, 4);

            $locked->update([
                'ai_topup_balance_mxn' => $newTopup,
            ]);

            $tenant->refresh();

            return AiWalletTransaction::withoutGlobalScope('tenant')->create([
                'tenant_id'         => $locked->id,
                'type'              => $type,
                'bucket'            => 'topup',
                'amount_mxn'        => $credit,
                'balance_after_mxn' => $balanceAfter,
                'tokens_used'       => 0,
                'module'            => 'billing',
                'stripe_session_id' => $stripeSessionId,
                'description'       => $description ?? 'Recarga de Bolsa de IA (no caduca)',
            ]);
        });
    }

    protected function sessionAlreadyProcessed(string $stripeSessionId): bool
    {
        return AiWalletTransaction::withoutGlobalScope('tenant')
            ->where('stripe_session_id', $stripeSessionId)
            ->exists();
    }

    protected function normalizeModule(string $module): string
    {
        $m = strtolower(trim($module));

        return match (true) {
            str_contains($m, 'chat')    => 'chatbot',
            str_contains($m, 'page')    => 'pages',
            str_contains($m, 'blog'),
            str_contains($m, 'post')    => 'blog',
            str_contains($m, 'catalog'),
            str_contains($m, 'product') => 'catalog',
            str_contains($m, 'image')   => 'images',
            default                     => 'general',
        };
    }
}