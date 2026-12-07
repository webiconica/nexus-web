<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pages', 'posts'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            try {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropUnique(['slug']);
                });
            } catch (\Throwable $e) {
                // Ignorar si el índice único simple no existía o tenía otro nombre
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->unique(['tenant_id', 'slug'], "{$tableName}_tenant_slug_unique");
            });
        }
    }

    public function down(): void
    {
        foreach (['pages', 'posts'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            try {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    $table->dropUnique("{$tableName}_tenant_slug_unique");
                });
            } catch (\Throwable $e) {
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->unique('slug');
            });
        }
    }
};