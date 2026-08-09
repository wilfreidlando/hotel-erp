<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Enums\RoleScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Permission (Module 4 — fine-grained capabilities, ADR-0032).
 *
 * Le catalogue est partagé par tous les tenants (GLOBAL). Chaque
 * permission est immuable : son slug est stable à vie (A5).
 *
 * Le scope est dérivé du slug (préfixe `platform.` / `group.` /
 * `establishment.`) et dupliqué en colonne pour les filtres rapides.
 *
 * ⚠ L'enum `App\Domain\Identity\Enums\Permission` est importé sous
 * l'alias `PermissionEnum` pour éviter le conflit de nom court
 * avec la classe locale `Permission`.
 */
class Permission extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'permissions';

    protected $fillable = [
        'slug', 'scope', 'name', 'group', 'description',
        'is_system', 'is_sensitive',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_sensitive' => 'boolean',
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions')
            ->withPivot('granted_at');
    }

    /**
     * Convertit le slug en enum. Throw si le slug n'est pas dans
     * l'enum (cas d'une permission seedée hors code — à investiguer).
     */
    public function toEnum(): PermissionEnum
    {
        return PermissionEnum::from($this->slug);
    }

    public function scopeEnum(): RoleScope
    {
        return RoleScope::from($this->scope);
    }
}
