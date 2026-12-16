<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'max_sites')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedSmallInteger('max_sites')->default(1)->after('tenant_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'max_sites')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('max_sites');
            });
        }
    }
};