<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantManualPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'recorded_by',
        'plan_code',
        'billing_cycle',
        'amount_mxn',
        'payment_method',
        'reference',
        'period_starts_at',
        'period_ends_at',
        'notes',
        'paid_at',
    ];

    protected $casts = [
        'amount_mxn'       => 'float',
        'period_starts_at' => 'datetime',
        'period_ends_at'   => 'datetime',
        'paid_at'          => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}