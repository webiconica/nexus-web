<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Permitir usuarios recién registrados sin tenant asignado aún
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'tenant_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable()->change();
            });
        }

        // 2. Estado de sincronización de dominio y SSL con CWP en tenants
        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                if (!Schema::hasColumn('tenants', 'cwp_domain_status')) {
                    // none | connected | error
                    $table->string('cwp_domain_status', 20)->default('none')->after('custom_domain');
                }
                if (!Schema::hasColumn('tenants', 'cwp_ssl_status')) {
                    // none | pending_dns | active | error
                    $table->string('cwp_ssl_status', 20)->default('none')->after('cwp_domain_status');
                }
                if (!Schema::hasColumn('tenants', 'cwp_last_error')) {
                    $table->string('cwp_last_error', 255)->nullable()->after('cwp_ssl_status');
                }
                if (!Schema::hasColumn('tenants', 'cwp_synced_at')) {
                    $table->timestamp('cwp_synced_at')->nullable()->after('cwp_last_error');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                $cols = array_filter([
                    'cwp_synced_at',
                    'cwp_last_error',
                    'cwp_ssl_status',
                    'cwp_domain_status',
                ], fn ($c) => Schema::hasColumn('tenants', $c));

                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};