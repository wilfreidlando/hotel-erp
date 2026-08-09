<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\EstablishmentRole;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Role (Module 4 — Administration & Sécurité des accès).
 *
 * ADR-0032 — Un rôle est soit un rôle catalogue (fermé, partagé
 * par tous les tenants au sein d'un scope) soit un rôle custom
 * créé par un client dans la limite de son périmètre.
 *
 * Multi-tenant :
 *   - Les rôles catalogue sont GLOBAUX (un seul row par slug au
 *     sein d'un scope, partagé entre tous les tenants).
 *   - Les rôles custom sont SCOPÉS à un `owner_group_id` OU
 *     `owner_establishment_id`. Chaque client a ses propres rôles
 *     custom, indépendants des autres clients.
 *
 * Source : D-021 (catalogue fermé affinable par retrait) + ADR-0032
 * §2.4 (« permissions globales, rôles par tenant »).
 */
class Role extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'roles';

    protected $fillable = [
        'slug', 'scope', 'name', 'description',
        'is_system', 'is_custom',
        'owner_group_id', 'owner_establishment_id',
        'priority', 'metadata',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_custom' => 'boolean',
        'priority' => 'integer',
        'metadata' => 'array',
    ];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')
            ->withPivot('granted_at');
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function ownerGroup(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Group::class, 'owner_group_id');
    }

    public function ownerEstablishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class, 'owner_establishment_id');
    }

    public function scopeEnum(): RoleScope
    {
        return RoleScope::from($this->scope);
    }

    /**
     * Le rôle est-il un rôle custom créé par un client ?
     */
    public function isCustom(): bool
    {
        return $this->is_custom === true
            && ($this->owner_group_id !== null || $this->owner_establishment_id !== null);
    }

    /**
     * Catalogue énuméré selon le scope.
     *
     * @return list<self>
     */
    public static function catalogFor(RoleScope $scope): array
    {
        return match ($scope) {
            RoleScope::PLATFORM => VendorRole::catalog(),
            RoleScope::GROUP => GroupRole::catalog(),
            RoleScope::ESTABLISHMENT => EstablishmentRole::catalog(),
        };
    }
}
