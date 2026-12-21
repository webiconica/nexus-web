<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_categories')) {
            Schema::create('product_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('product_categories')->nullOnDelete();
                $table->string('name', 150);
                $table->string('slug', 160);
                $table->text('description')->nullable();
                $table->string('image', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['tenant_id', 'slug']);
                $table->index(['tenant_id', 'is_active', 'sort_order']);
            });
        }

        if (!Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
                $table->string('name', 200);
                $table->string('slug', 210);
                $table->string('sku', 80)->nullable();
                // Nullable: si es null se muestra "A cotizar"
                $table->decimal('price', 12, 2)->nullable();
                $table->string('currency', 3)->default('MXN');
                $table->text('short_description')->nullable();
                $table->longText('description')->nullable();
                // JSON: [{"label": "Material", "value": "Acero inox"}]
                $table->json('specifications')->nullable();
                // JSON: [{"name": "Tamaño", "options": ["Chico", "Grande"]}]
                $table->json('variants')->nullable();
                $table->string('image', 255)->nullable();
                // JSON: ["https://.../img1.webp", ...]
                $table->json('gallery')->nullable();
                $table->string('datasheet_path', 255)->nullable();
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_active')->default(true);
                $table->string('meta_title', 160)->nullable();
                $table->string('meta_description', 255)->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'slug']);
                $table->index(['tenant_id', 'category_id', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_categories');
    }
};