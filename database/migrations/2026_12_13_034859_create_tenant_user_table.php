<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tenant_user')) {
            Schema::create('tenant_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role', 30)->default('owner');
                $table->timestamps();

                $table->unique(['tenant_id', 'user_id'], 'tenant_user_unique');
            });
        }

        // Respaldar automáticamente las asignaciones actuales de users.tenant_id
        $validTenantIds = DB::table('tenants')->pluck('id')->flip()->all();
        $users = DB::table('users')->whereNotNull('tenant_id')->get(['id', 'tenant_id']);
        $now = now();

        foreach ($users as $user) {
            if (isset($validTenantIds[$user->tenant_id])) {
                DB::table('tenant_user')->insertOrIgnore([
                    'tenant_id'  => $user->tenant_id,
                    'user_id'    => $user->id,
                    'role'       => 'owner',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_user');
    }
};