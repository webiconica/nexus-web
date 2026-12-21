<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'slug',
        'sku',
        'price',
        'currency',
        'short_description',
        'description',
        'specifications',
        'variants',
        'image',
        'gallery',
        'datasheet_path',
        'is_featured',
        'is_active',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'price'          => 'float',
        'specifications' => 'array',
        'variants'       => 'array',
        'gallery'        => 'array',
        'is_featured'    => 'boolean',
        'is_active'      => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function formattedPrice(): string
    {
        if ($this->price === null) {
            return 'A cotizar';
        }

        return '$' . number_format($this->price, 2) . ' ' . ($this->currency ?: 'MXN');
    }
}