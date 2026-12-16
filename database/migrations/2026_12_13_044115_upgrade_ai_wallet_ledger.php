<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                if (!Schema::hasColumn('tenants', 'ai_included_balance_mxn')) {
                    $table->decimal('ai_included_balance_mxn', 12, 4)
                        ->default(0)
                        ->after('ai_allow_byok');
                }
                if (!Schema::hasColumn('tenants', 'ai_topup_balance_mxn')) {
                    $table->decimal('ai_topup_balance_mxn', 12, 4)
                        ->default(0)
                        ->after('ai_included_balance_mxn');
                }
                if (!Schema::hasColumn('tenants', 'ai_unlimited')) {
                    $table->boolean('ai_unlimited')
                        ->default(false)
                        ->after('ai_topup_balance_mxn');
                }
                if (!Schema::hasColumn('tenants', 'ai_trial_used')) {
                    $table->boolean('ai_trial_used')
                        ->default(false)
                        ->after('ai_unlimited');
                }
                if (!Schema::hasColumn('tenants', 'ai_cycle_renews_at')) {
                    $table->timestamp('ai_cycle_renews_at')
                        ->nullable()
                        ->after('ai_trial_used');
                }
            });

            // Migrar saldos actuales desde ai_credit_limit_mxn sin perder crédito de clientes existentes
            $tenants = DB::table('tenants')->get();
            foreach ($tenants as $tenant) {
                $isUnlimited = ((int) $tenant->id === 1) || ($tenant->ai_credit_limit_mxn === null);

                if ($isUnlimited) {
                    DB::table('tenants')->where('id', $tenant->id)->update([
                        'ai_unlimited' => true,
                    ]);
                    continue;
                }

                $spent = Schema::hasTable('ai_usage_logs')
                    ? (float) DB::table('ai_usage_logs')
                        ->where('tenant_id', $tenant->id)
                        ->where('key_source', 'platform')
                        ->sum('cost_mxn')
                    : 0.0;

                $remaining = round(max(0, (float) $tenant->ai_credit_limit_mxn - $spent), 4);

                DB::table('tenants')->where('id', $tenant->id)->update([
                    'ai_included_balance_mxn' => $remaining,
                    'ai_unlimited'            => false,
                ]);
            }
        }

        if (!Schema::hasTable('ai_wallet_transactions')) {
            Schema::create('ai_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                // trial_grant | monthly_grant | topup_purchase | usage_debit | bonus | manual_adjustment
                $table->string('type', 30)->index();
                // included | topup | mixed
                $table->string('bucket', 20)->default('included');
                // Positivo para abonos, negativo para cargos
                $table->decimal('amount_mxn', 12, 4);
                $table->decimal('balance_after_mxn', 12, 4);
                $table->unsignedInteger('tokens_used')->default(0);
                // chatbot | pages | blog | catalog | images | general | billing
                $table->string('module', 40)->default('general')->index();
                $table->string('model', 80)->nullable();
                $table->string('stripe_session_id', 191)->nullable()->unique();
                $table->string('description', 255)->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'created_at']);
                $table->index(['tenant_id', 'module']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_wallet_transactions');

        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                foreach ([
                    'ai_cycle_renews_at',
                    'ai_trial_used',
                    'ai_unlimited',
                    'ai_topup_balance_mxn',
                    'ai_included_balance_mxn',
                ] as $col) {
                    if (Schema::hasColumn('tenants', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};