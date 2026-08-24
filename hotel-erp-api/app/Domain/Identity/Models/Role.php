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
use Illuminate\Database\Eloquent\SoftDeletes;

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
    use SoftDeletes;

    protected $table = 'roles';

    protected $fillable = [
        'slug', 'scope', 'name', 'description',
        'is_system', 'is_custom',
        'owner_group_id', 'owner_establishment_id',
        'priority', 'metadata',
        'forked_from_role_id',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_custom' => 'boolean',
        'priority' => 'integer',
        'metadata' => 'array',
    ];

    /**
     * Exposé en JSON (patron unique de sérialisation des rôles :
     * les trois contrôleurs RBAC — établissement/groupe/plateforme —
     * renvoient le modèle brut) pour que l'écran n'ait jamais à
     * recopier la liste des slugs protégés (ADR-0059 §3.5).
     *
     * @var list<string>
     */
    protected $appends = ['is_protected'];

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

    /**
     * ADR-0059 — le rôle catalogue dont ce rôle est une copie
     * transparente (fork), ou `null` si ce rôle n'est pas un fork.
     */
    public function forkedFromRole(): BelongsTo
    {
        return $this->belongsTo(self::class, 'forked_from_role_id');
    }

    /**
     * Les forks existants de ce rôle catalogue (un par propriétaire
     * qui l'a personnalisé — au plus un par établissement/groupe).
     */
    public function forks(): HasMany
    {
        return $this->hasMany(self::class, 'forked_from_role_id');
    }

    public function scopeEnum(): RoleScope
    {
        return RoleScope::from($this->scope);
    }

    /**
     * Le rôle est-il un rôle personnalisé créé par un client ?
     *
     * Correction (Chantier 26) : l'ancienne condition excluait à tort
     * les rôles personnalisés du périmètre **plateforme**, qui n'ont
     * ni `owner_group_id` ni `owner_establishment_id` par construction
     * (ADR-0037 §3.1 — la plateforme est un périmètre global, sans
     * propriétaire multiple). `is_custom` seul fait foi.
     */
    public function isCustom(): bool
    {
        return $this->is_custom === true;
    }

    /**
     * ADR-0059/D-076 — le rôle admin de chaque portail détient déjà
     * tout le catalogue de permissions du périmètre : il n'est jamais
     * forkable, ni éditable directement. Un rôle non catalogue
     * (personnalisé ou fork) n'est jamais protégé.
     */
    public function isProtected(): bool
    {
        if ($this->is_system !== true) {
            return false;
        }

        return match ($this->scopeEnum()) {
            RoleScope::PLATFORM => VendorRole::from($this->slug)->isProtected(),
            RoleScope::GROUP => GroupRole::from($this->slug)->isProtected(),
            RoleScope::ESTABLISHMENT => EstablishmentRole::from($this->slug)->isProtected(),
        };
    }

    /**
     * Accesseur JSON de `isProtected()` — voir `$appends`.
     */
    public function getIsProtectedAttribute(): bool
    {
        return $this->isProtected();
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
