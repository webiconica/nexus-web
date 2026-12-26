<?php

namespace App\Traits;

use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::creating(function (Model $model) {
            if (empty($model->tenant_id)) {
                $tenantId = TenantContext::id();
                if ($tenantId !== null) {
                    $model->tenant_id = $tenantId;
                }
            }
        });

        static::addGlobalScope('tenant', function (Builder $builder) {
            // Permitir migraciones/seeders en CLI salvo que se haya bloqueado con setNone()
            if (app()->runningInConsole() && !TenantContext::isExplicitlyEmpty() && TenantContext::id() === null) {
                return;
            }

            $tenantId = TenantContext::id();
            $column   = $builder->getModel()->getTable() . '.tenant_id';

            if ($tenantId === null) {
                $builder->whereRaw('1 = 0');
                return;
            }

            $builder->where($column, $tenantId);
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}