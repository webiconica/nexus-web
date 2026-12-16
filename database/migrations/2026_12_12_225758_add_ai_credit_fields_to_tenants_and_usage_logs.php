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
                if (!Schema::hasColumn('tenants', 'ai_credit_limit_mxn')) {
                    // null = ilimitado (ideal para Tenant #1 o planes internos)
                    $table->decimal('ai_credit_limit_mxn', 10, 2)
                        ->nullable()
                        ->default(20.00)
                        ->after('monthly_chat_limit');
                }

                if (!Schema::hasColumn('tenants', 'ai_allow_byok')) {
                    $table->boolean('ai_allow_byok')
                        ->default(true)
                        ->after('ai_credit_limit_mxn');
                }
            });

            // Dejar al Tenant principal (ID 1) sin tope de saldo
            DB::table('tenants')->where('id', 1)->update([
                'ai_credit_limit_mxn' => null,
                'ai_allow_byok'       => true,
            ]);
        }

        if (Schema::hasTable('ai_usage_logs')) {
            Schema::table('ai_usage_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('ai_usage_logs', 'key_source')) {
                    // 'platform' (tu llave maestra) o 'byok' (llave propia del cliente)
                    $table->string('key_source', 20)
                        ->default('platform')
                        ->after('model')
                        ->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                if (Schema::hasColumn('tenants', 'ai_allow_byok')) {
                    $table->dropColumn('ai_allow_byok');
                }
                if (Schema::hasColumn('tenants', 'ai_credit_limit_mxn')) {
                    $table->dropColumn('ai_credit_limit_mxn');
                }
            });
        }

        if (Schema::hasTable('ai_usage_logs')) {
            Schema::table('ai_usage_logs', function (Blueprint $table) {
                if (Schema::hasColumn('ai_usage_logs', 'key_source')) {
                    $table->dropColumn('key_source');
                }
            });
        }
    }
};