<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['tenant_id', 'name', 'email', 'password', 'max_sites'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'max_sites'         => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function isTenantAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    /**
     * Devuelve todos los sitios que esta cuenta puede administrar desde el selector.
     */
    public function accessibleTenants(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Tenant::orderBy('id')->get();
        }

        return Tenant::where('is_active', true)
            ->where(function ($query) {
                $query->where('id', $this->tenant_id)
                    ->orWhereHas('users', fn ($q) => $q->where('users.id', $this->id));
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Valida si el usuario tiene permiso real para cambiar al tenant indicado.
     */
    public function canAccessTenant(int $tenantId): bool
    {
        if ($this->isSuperAdmin()) {
            return Tenant::where('id', $tenantId)->exists();
        }

        $isActive = Tenant::where('id', $tenantId)
            ->where('is_active', true)
            ->exists();

        if (!$isActive) {
            return false;
        }

        if ((int) $this->tenant_id === $tenantId) {
            return true;
        }

        return $this->tenants()->where('tenants.id', $tenantId)->exists();
    }

    /**
     * Límite máximo de sitios permitidos para esta cuenta (null = ilimitado para Super Admin).
     */
    public function maxSitesLimit(): ?int
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        return max(1, (int) ($this->max_sites ?? 1));
    }

    /**
     * Indica si la cuenta aún tiene cupo para crear otro sitio desde su panel.
     */
    public function canCreateMoreSites(): bool
    {
        $limit = $this->maxSitesLimit();

        if ($limit === null) {
            return true;
        }

        return $this->accessibleTenants()->count() < $limit;
    }

    /**
     * Espacios disponibles para crear sitios (null = ilimitado).
     */
    public function remainingSiteSlots(): ?int
    {
        $limit = $this->maxSitesLimit();

        if ($limit === null) {
            return null;
        }

        return max(0, $limit - $this->accessibleTenants()->count());
    }
}