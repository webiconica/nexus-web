<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['tenant_id', 'name', 'email', 'password', 'max_sites'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    public const MAX_DRAFT_SITES = 2;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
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
     * Consulta base de todos los tenants vinculados a este usuario (pivote o tenant_id principal).
     */
    protected function ownedTenantsQuery(): Builder
    {
        return Tenant::query()->where(function (Builder $query) {
            if (!empty($this->tenant_id)) {
                $query->where('id',$this->tenant_id)
                    ->orWhereHas('users', fn (Builder $q) => $q->where('users.id',$this->id));
            } else {
                $query->whereHas('users', fn (Builder$q) => $q->where('users.id',$this->id));
            }
        });
    }

    /**
     * Devuelve todos los sitios activos que esta cuenta puede administrar desde el selector.
     */
    public function accessibleTenants(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Tenant::orderBy('id')->get();
        }

        return $this->ownedTenantsQuery()
            ->where('is_active', true)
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

        $isActive = Tenant::where('id',$tenantId)
            ->where('is_active', true)
            ->exists();

        if (!$isActive) {
            return false;
        }

        if (!empty($this->tenant_id) && (int) $this->tenant_id ===$tenantId) {
            return true;
        }

        return $this->tenants()->where('tenants.id',$tenantId)->exists();
    }

    /**
     * Cantidad de sitios en modo prueba / sin pago activo que posee el usuario.
     */
    public function draftSitesCount(): int
    {
        if ($this->isSuperAdmin()) {
            return 0;
        }

        return $this->ownedTenantsQuery()
            ->where(function (Builder $q) {$q->whereNull('subscription_status')
                    ->orWhereNotIn('subscription_status', ['active', 'internal']);
            })
            ->count();
    }

    /**
     * Cantidad de sitios publicados / pagados activos (ilimitados).
     */
    public function publishedSitesCount(): int
    {
        if ($this->isSuperAdmin()) {
            return Tenant::whereIn('subscription_status', ['active', 'internal'])->count();
        }

        return $this->ownedTenantsQuery()
            ->whereIn('subscription_status', ['active', 'internal'])
            ->count();
    }

    /**
     * Puede crear un nuevo sitio de prueba si tiene menos de 2 sin publicar.
     */
    public function canCreateMoreSites(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->draftSitesCount() < self::MAX_DRAFT_SITES;
    }

    /**
     * Espacios de prueba disponibles (null = ilimitado para Super Admin).
     */
    public function remainingDraftSlots(): ?int
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        return max(0, self::MAX_DRAFT_SITES - $this->draftSitesCount());
    }

    /**
     * Compatibilidad con llamadas heredadas: límite de sitios en prueba (null = ilimitado).
     */
    public function maxSitesLimit(): ?int
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        return self::MAX_DRAFT_SITES;
    }

    /**
     * Compatibilidad con llamadas heredadas: espacios de prueba disponibles.
     */
    public function remainingSiteSlots(): ?int
    {
        return $this->remainingDraftSlots();
    }
}