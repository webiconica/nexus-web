<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantModule extends Model
{
    protected $fillable = [
        'tenant_id',
        'module_key',
        'is_enabled',
        'is_purchased',
        'stripe_subscription_item_id',
        'settings',
        'activated_at',
    ];

    protected $casts = [
        'is_enabled'   => 'boolean',
        'is_purchased' => 'boolean',
        'settings'     => 'array',
        'activated_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}