<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UserRole (Module 4 — rattachement utilisateur ↔ rôle scopé).
 *
 * ADR-0032 — Un user_roles a **exactement un périmètre** :
 *   - group_id : rôle de périmètre groupe (responsable de groupe,
 *     contrôleur de gestion, etc.). Le user n'a aucun droit
 *     d'exploitation — P4.
 *   - establishment_id : rôle d'exploitation. Isolation par
 *     établissement via RLS.
 *   - (group_id ET establishment_id NULL) : rôle plateforme
 *     (équipe éditeur). Pas de périmètre client.
 *
 * Invariant enforced au niveau DB par la contrainte CHECK
 * `user_roles_perimeter_check` (cf. migration 003).
 */
class UserRole extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'user_roles';

    protected $fillable = [
        'user_id', 'role_id',
        'group_id', 'establishment_id', 'department_id',
        'granted_by', 'granted_at', 'expires_at',
        'revoked_at', 'revoked_by', 'revoked_reason',
        'metadata',
    ];

    protected $casts = [
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Group::class, 'group_id');
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class, 'establishment_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Department::class, 'department_id');
    }

    public function overrides(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserRolePermissionOverride::class, 'user_role_id');
    }

    /**
     * Le rattachement est-il actif ?
     */
    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }
        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }

    public function perimeterScope(): \App\Domain\Identity\Enums\RoleScope
    {
        if ($this->group_id !== null) {
            return \App\Domain\Identity\Enums\RoleScope::GROUP;
        }
        if ($this->establishment_id !== null) {
            return \App\Domain\Identity\Enums\RoleScope::ESTABLISHMENT;
        }
        return \App\Domain\Identity\Enums\RoleScope::PLATFORM;
    }
}
