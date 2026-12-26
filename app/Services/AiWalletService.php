<?php

namespace App\Services;

use App\Models\AiUsageLog;
use App\Models\AiWalletTransaction;
use App\Models\Setting;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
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

            $newIncluded  = round(max(0, $included - $fromIncluded), 4);
            $newTopup     = round(max(0, $topup - $fromTopup), 4);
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

            DB::afterCommit(fn () => self::forgetStatusCache($locked->id));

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

            $grant        = round(max(0, $amountMxn), 4);
            $newIncluded  = $grant;
            $balanceAfter = round($newIncluded + (float) $locked->ai_topup_balance_mxn, 4);

            $locked->update([
                'ai_included_balance_mxn' => $newIncluded,
                'ai_trial_used'           => true,
                'ai_cycle_renews_at'      => now()->addDays(30),
            ]);

            $tenant->refresh();

            DB::afterCommit(fn () => self::forgetStatusCache($locked->id));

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

            $grant        = round(max(0, $amountMxn), 4);
            $balanceAfter = round($grant + (float) $locked->ai_topup_balance_mxn, 4);

            $locked->update([
                'ai_included_balance_mxn' => $grant,
                'ai_cycle_renews_at'      => now()->addMonth(),
            ]);

            $tenant->refresh();

            DB::afterCommit(fn () => self::forgetStatusCache($locked->id));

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

            $credit       = round(max(0, $creditMxn), 4);
            $newTopup     = round((float) $locked->ai_topup_balance_mxn + $credit, 4);
            $balanceAfter = round((float) $locked->ai_included_balance_mxn + $newTopup, 4);

            $locked->update([
                'ai_topup_balance_mxn' => $newTopup,
            ]);

            $tenant->refresh();

            DB::afterCommit(fn () => self::forgetStatusCache($locked->id));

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

    public static function statusCacheKey(int $tenantId): string
    {
        return "ai_status_bar_tenant_{$tenantId}";
    }

    public static function forgetStatusCache(int $tenantId): void
    {
        Cache::forget(self::statusCacheKey($tenantId));
    }

    /**
     * Resumen compacto del mes/ciclo actual para la barra de estado de IA en layouts/app.
     */
    public static function getStatusBarSummary(?Tenant $tenant = null): ?array
    {
        if (!$tenant) {
            return null;
        }

        return Cache::remember(self::statusCacheKey($tenant->id), 60, function () use ($tenant) {
            $fresh = Tenant::whereKey($tenant->id)
                ->select([
                    'id',
                    'ai_included_balance_mxn',
                    'ai_topup_balance_mxn',
                    'ai_unlimited',
                    'ai_allow_byok',
                    'ai_cycle_renews_at',
                    'subscription_status',
                ])
                ->first();

            if (!$fresh) {
                return null;
            }

            $aiEnabledRaw = Setting::withoutGlobalScope('tenant')
                ->where('tenant_id', $fresh->id)
                ->where('key', 'ai_enabled')
                ->value('value');
            $aiEnabled = $aiEnabledRaw === null || $aiEnabledRaw === '' || $aiEnabledRaw === '1';

            $ownKey = trim((string) Setting::withoutGlobalScope('tenant')
                ->where('tenant_id', $fresh->id)
                ->where('key', 'gemini_api_key')
                ->value('value'));
            $usingByok = (bool) ($fresh->ai_allow_byok ?? true) && $ownKey !== '';

            // 1. Modo llave propia (BYOK) o cuenta ilimitada: muestra gasto del mes calendario
            if ($usingByok || $fresh->ai_unlimited) {
                $spentMonth = (float) AiUsageLog::withoutGlobalScope('tenant')
                    ->where('tenant_id', $fresh->id)
                    ->where('key_source', $usingByok ? 'byok' : 'platform')
                    ->where('created_at', '>=', now()->startOfMonth())
                    ->sum('cost_mxn');

                return [
                    'mode'             => $usingByok ? 'byok' : 'unlimited',
                    'ai_enabled'       => $aiEnabled,
                    'active_bucket'    => $usingByok ? 'byok' : 'unlimited',
                    'spent_month_mxn'  => round($spentMonth, 2),
                    'included_balance' => 0.0,
                    'included_limit'   => 0.0,
                    'included_spent'   => 0.0,
                    'included_pct'     => 0.0,
                    'topup_balance'    => round((float) ($fresh->ai_topup_balance_mxn ?? 0), 2),
                    'topup_spent'      => 0.0,
                    'total_balance'    => 0.0,
                    'is_low'           => false,
                    'renews_at'        => null,
                ];
            }

            // 2. Modo plataforma (dos cubetas: mensual incluido + bolsas extra)
            $rawIncluded = (float) ($fresh->ai_included_balance_mxn ?? 0);
            $rawTopup    = (float) ($fresh->ai_topup_balance_mxn ?? 0);
            $rawTotal    = $rawIncluded + $rawTopup;

            // Tomar el último abono de prueba ($10) o mensual ($50) como inicio real del ciclo
            $lastGrant = AiWalletTransaction::withoutGlobalScope('tenant')
                ->where('tenant_id', $fresh->id)
                ->whereIn('type', [
                    AiWalletTransaction::TYPE_TRIAL_GRANT,
                    AiWalletTransaction::TYPE_MONTHLY_GRANT,
                ])
                ->latest('id')
                ->first(['amount_mxn', 'created_at']);

            $cycleStart = $lastGrant?->created_at ?? now()->startOfMonth();

            $totalDebitedCycle = (float) AiWalletTransaction::withoutGlobalScope('tenant')
                ->where('tenant_id', $fresh->id)
                ->where('type', AiWalletTransaction::TYPE_USAGE_DEBIT)
                ->where('created_at', '>=', $cycleStart)
                ->selectRaw('COALESCE(SUM(ABS(amount_mxn)), 0) as total')
                ->value('total');

            if ($lastGrant) {
                $includedLimit = max((float) $lastGrant->amount_mxn, $rawIncluded);
                $includedSpent = min($totalDebitedCycle, max(0, $includedLimit - $rawIncluded));
                $topupSpent    = max(0, $totalDebitedCycle - $includedSpent);
            } else {
                // Respaldo si el tenant recibió saldo manual/tinker sin asiento de abono mensual
                $topupOnly = (float) AiWalletTransaction::withoutGlobalScope('tenant')
                    ->where('tenant_id', $fresh->id)
                    ->where('type', AiWalletTransaction::TYPE_USAGE_DEBIT)
                    ->where('bucket', 'topup')
                    ->where('created_at', '>=', $cycleStart)
                    ->selectRaw('COALESCE(SUM(ABS(amount_mxn)), 0) as total')
                    ->value('total');

                $topupSpent    = $topupOnly;
                $includedSpent = max(0, $totalDebitedCycle - $topupSpent);
                $defaultBase   = $fresh->subscription_status === 'trialing' ? 10.00 : 50.00;
                $includedLimit = max($defaultBase, $rawIncluded + $includedSpent);
            }

            $activeBucket = match (true) {
                $rawTotal <= 0.0001   => 'empty',
                $rawIncluded > 0.0001 => 'included',
                default               => 'topup',
            };

            $includedPct = $includedLimit > 0
                ? min(100, round(($includedSpent / $includedLimit) * 100, 1))
                : 0;

            return [
                'mode'             => 'platform',
                'ai_enabled'       => $aiEnabled,
                'active_bucket'    => $activeBucket,
                'spent_month_mxn'  => round($totalDebitedCycle, 2),
                'included_balance' => round($rawIncluded, 2),
                'included_limit'   => round($includedLimit, 2),
                'included_spent'   => round($includedSpent, 2),
                'included_pct'     => $includedPct,
                'topup_balance'    => round($rawTopup, 2),
                'topup_spent'      => round($topupSpent, 2),
                'total_balance'    => round($rawTotal, 2),
                'is_low'           => $rawTotal > 0.0001 && $rawTotal <= 10.00,
                'renews_at'        => $fresh->ai_cycle_renews_at?->format('d/m'),
            ];
        });
    }
}