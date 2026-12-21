<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('post_categories')) {
            Schema::create('post_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('slug', 140);
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['tenant_id', 'slug']);
                $table->index(['tenant_id', 'is_active', 'sort_order']);
            });
        }

        if (Schema::hasTable('posts')) {
            Schema::table('posts', function (Blueprint $table) {
                if (!Schema::hasColumn('posts', 'post_category_id')) {
                    $table->foreignId('post_category_id')
                        ->nullable()
                        ->after('tenant_id')
                        ->constrained('post_categories')
                        ->nullOnDelete();
                }

                if (!Schema::hasColumn('posts', 'ai_generated')) {
                    $table->boolean('ai_generated')->default(false)->after('is_published');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('posts')) {
            Schema::table('posts', function (Blueprint $table) {
                if (Schema::hasColumn('posts', 'post_category_id')) {
                    $table->dropConstrainedForeignId('post_category_id');
                }
                if (Schema::hasColumn('posts', 'ai_generated')) {
                    $table->dropColumn('ai_generated');
                }
            });
        }

        Schema::dropIfExists('post_categories');
    }
};