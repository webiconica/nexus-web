<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class AiUsageLog extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'tenant_id',
        'module',
        'model',
        'key_source',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'cost_usd',
        'cost_mxn',
    ];
}