<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('posts')) {
            Schema::table('posts', function (Blueprint $table) {
                if (!Schema::hasColumn('posts', 'meta_title')) {
                    $table->string('meta_title', 255)->nullable()->after('featured_image');
                }
                if (!Schema::hasColumn('posts', 'meta_description')) {
                    $table->text('meta_description')->nullable()->after('meta_title');
                }
                if (!Schema::hasColumn('posts', 'meta_keywords')) {
                    $table->text('meta_keywords')->nullable()->after('meta_description');
                }
                if (!Schema::hasColumn('posts', 'og_image_path')) {
                    $table->string('og_image_path', 500)->nullable()->after('meta_keywords');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('posts')) {
            Schema::table('posts', function (Blueprint $table) {
                foreach (['meta_title', 'meta_description', 'meta_keywords', 'og_image_path'] as $col) {
                    if (Schema::hasColumn('posts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};