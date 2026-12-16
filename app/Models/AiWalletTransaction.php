<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiWalletTransaction extends Model
{
    use BelongsToTenant;

    public const TYPE_TRIAL_GRANT       = 'trial_grant';
    public const TYPE_MONTHLY_GRANT     = 'monthly_grant';
    public const TYPE_TOPUP_PURCHASE    = 'topup_purchase';
    public const TYPE_USAGE_DEBIT       = 'usage_debit';
    public const TYPE_BONUS             = 'bonus';
    public const TYPE_MANUAL_ADJUSTMENT = 'manual_adjustment';

    protected $fillable = [
        'tenant_id',
        'type',
        'bucket',
        'amount_mxn',
        'balance_after_mxn',
        'tokens_used',
        'module',
        'model',
        'stripe_session_id',
        'description',
    ];

    protected $casts = [
        'amount_mxn'        => 'float',
        'balance_after_mxn' => 'float',
        'tokens_used'       => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}