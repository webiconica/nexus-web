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
                if (!Schema::hasColumn('tenants', 'plan_code')) {
                    // presencia_anual | comercial_anual | ia_mensual | ia_anual | internal
                    $table->string('plan_code', 40)
                        ->default('ia_mensual')
                        ->index()
                        ->after('plan');
                }

                if (!Schema::hasColumn('tenants', 'billing_mode')) {
                    // stripe | manual | internal
                    $table->string('billing_mode', 20)
                        ->default('stripe')
                        ->index()
                        ->after('billing_cycle');
                }

                if (!Schema::hasColumn('tenants', 'allow_stripe_billing')) {
                    // null = heredar config global/plan | true = forzar ON | false = forzar OFF
                    $table->boolean('allow_stripe_billing')
                        ->nullable()
                        ->after('billing_mode');
                }

                if (!Schema::hasColumn('tenants', 'allow_manual_billing')) {
                    // null = heredar config global/plan | true = forzar ON | false = forzar OFF
                    $table->boolean('allow_manual_billing')
                        ->nullable()
                        ->after('allow_stripe_billing');
                }

                if (!Schema::hasColumn('tenants', 'last_manual_payment_at')) {
                    $table->timestamp('last_manual_payment_at')
                        ->nullable()
                        ->after('subscription_ends_at');
                }

                if (!Schema::hasColumn('tenants', 'manual_billing_notes')) {
                    $table->string('manual_billing_notes', 255)
                        ->nullable()
                        ->after('last_manual_payment_at');
                }
            });

            // 1. Proteger Tenant #1 como cuenta interna
            $tenant1Update = [
                'plan_code'           => 'internal',
                'billing_mode'        => 'internal',
                'subscription_status' => 'internal',
            ];
            if (Schema::hasColumn('tenants', 'ai_unlimited')) {
                $tenant1Update['ai_unlimited'] = true;
            }
            DB::table('tenants')->where('id', 1)->update($tenant1Update);

            // 2. Migrar tenants existentes sin perder su modalidad actual
            $existingTenants = DB::table('tenants')->where('id', '!=', 1)->get([
                'id',
                'billing_cycle',
                'stripe_subscription_id',
                'subscription_status',
            ]);

            foreach ($existingTenants as $t) {
                $planCode = ($t->billing_cycle === 'annual') ? 'ia_anual' : 'ia_mensual';
                $billingMode = (!empty($t->stripe_subscription_id) || $t->subscription_status === 'pending_checkout')
                    ? 'stripe'
                    : 'manual';

                DB::table('tenants')->where('id', $t->id)->update([
                    'plan_code'    => $planCode,
                    'billing_mode' => $billingMode,
                ]);
            }
        }

        // 3. Historial de pagos manuales (SPEI / transferencia / efectivo)
        if (!Schema::hasTable('tenant_manual_payments')) {
            Schema::create('tenant_manual_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('plan_code', 40)->index();
                $table->string('billing_cycle', 20); // monthly | annual
                $table->decimal('amount_mxn', 10, 2);
                $table->string('payment_method', 30)->default('spei'); // spei | transferencia | efectivo | deposito | otro
                $table->string('reference', 120)->nullable();
                $table->timestamp('period_starts_at')->nullable();
                $table->timestamp('period_ends_at')->nullable();
                $table->text('notes')->nullable();
                // Evita SQLSTATE 1067 en modos estrictos de MySQL/MariaDB
                $table->timestamp('paid_at')->useCurrent();
                $table->timestamps();

                $table->index(['tenant_id', 'paid_at']);
            });
        }

        // 4. Interruptores globales de cobro (almacenados en settings del Tenant #1)
        if (Schema::hasTable('settings') && DB::table('tenants')->where('id', 1)->exists()) {
            $now = now();
            $defaultPlanMethods = json_encode([
                'presencia_anual' => ['stripe' => true, 'manual' => true],
                'comercial_anual' => ['stripe' => true, 'manual' => true],
                'ia_mensual'      => ['stripe' => true, 'manual' => true],
                'ia_anual'        => ['stripe' => true, 'manual' => true],
            ]);

            $platformSettings = [
                'billing_stripe_enabled' => '1',
                'billing_manual_enabled' => '1',
                'billing_plan_methods'   => $defaultPlanMethods,
            ];

            foreach ($platformSettings as $key => $value) {
                $exists = DB::table('settings')
                    ->where('tenant_id', 1)
                    ->where('key', $key)
                    ->exists();

                if (!$exists) {
                    DB::table('settings')->insert([
                        'tenant_id'  => 1,
                        'key'        => $key,
                        'value'      => $value,
                        'type'       => 'text',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_manual_payments');

        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->where('tenant_id', 1)
                ->whereIn('key', [
                    'billing_stripe_enabled',
                    'billing_manual_enabled',
                    'billing_plan_methods',
                ])
                ->delete();
        }

        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                $cols = array_filter([
                    'manual_billing_notes',
                    'last_manual_payment_at',
                    'allow_manual_billing',
                    'allow_stripe_billing',
                    'billing_mode',
                    'plan_code',
                ], fn ($c) => Schema::hasColumn('tenants', $c));

                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};