<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenants')) {
            return;
        }

        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'stripe_customer_id')) {
                $table->string('stripe_customer_id', 100)->nullable()->unique()->after('api_key');
            }
            if (!Schema::hasColumn('tenants', 'stripe_subscription_id')) {
                $table->string('stripe_subscription_id', 100)->nullable()->unique()->after('stripe_customer_id');
            }
            if (!Schema::hasColumn('tenants', 'billing_cycle')) {
                // monthly | annual
                $table->string('billing_cycle', 20)->nullable()->after('stripe_subscription_id');
            }
            if (!Schema::hasColumn('tenants', 'subscription_status')) {
                // pending_checkout | trialing | active | past_due | canceled | internal
                $table->string('subscription_status', 30)->default('active')->index()->after('billing_cycle');
            }
            if (!Schema::hasColumn('tenants', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable()->after('subscription_status');
            }
            if (!Schema::hasColumn('tenants', 'subscription_ends_at')) {
                $table->timestamp('subscription_ends_at')->nullable()->after('trial_ends_at');
            }
            if (!Schema::hasColumn('tenants', 'annual_bonus_granted')) {
                $table->boolean('annual_bonus_granted')->default(false)->after('subscription_ends_at');
            }
        });

        DB::table('tenants')->where('id', 1)->update([
            'subscription_status' => 'internal',
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('tenants')) {
            return;
        }

        Schema::table('tenants', function (Blueprint $table) {
            $cols = array_filter([
                'annual_bonus_granted',
                'subscription_ends_at',
                'trial_ends_at',
                'subscription_status',
                'billing_cycle',
                'stripe_subscription_id',
                'stripe_customer_id',
            ], fn ($c) => Schema::hasColumn('tenants', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};