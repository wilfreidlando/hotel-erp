<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UserRolePermissionOverride — affinage par retrait (D-021 §3).
 *
 * Pour un (user, role, permission) donné, indique que la
 * permission doit être retirée de l'ensemble effectif.
 *
 * JAMAIS on n'utilise cette table pour ajouter une permission
 * au-delà du rôle : c'est la règle A6 (pas d'implicite) et D-021
 * (catalogue fermé affinable par retrait seulement).
 *
 * Le retrait est tracé : `granted_by` (qui a retiré), `reason`
 * (motif métier), `granted_at` (quand). Une réactivation est
 * traçable par `revoked_at`.
 */
class UserRolePermissionOverride extends Model
{
    use HasUuids;

    protected $table = 'user_role_permission_overrides';

    protected $fillable = [
        'user_id', 'user_role_id', 'permission_id',
        'reason', 'granted_by', 'granted_at',
        'revoked_at', 'revoked_by',
    ];

    protected $casts = [
        'granted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function userRole(): BelongsTo
    {
        return $this->belongsTo(UserRole::class, 'user_role_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'permission_id');
    }

    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }
}
