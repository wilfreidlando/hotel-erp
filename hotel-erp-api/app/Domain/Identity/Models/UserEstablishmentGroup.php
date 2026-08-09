<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Establishment\Models\Group;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot : rattachement utilisateur → groupe (périmètre 2).
 *
 * Voir : permissions §2 (les trois périmètres d'habilitation),
 * ADR-0031 (séparation structurelle des trois niveaux).
 *
 * Un utilisateur peut détenir plusieurs rattachements de périmètre
 * groupe (un par rôle) sur un même groupe, ou sur plusieurs groupes
 * (multi-groupe futur). Le rôle est ici un slug du catalogue fermé
 * du niveau groupe (D-021) : group_admin, group_viewer, etc.
 */
class UserEstablishmentGroup extends Model
{
    use HasUuids;

    protected $table = 'user_groups';

    protected $fillable = [
        'user_id', 'group_id', 'role_slug',
        'active', 'joined_at', 'left_at',
        'granted_by', 'revoked_by', 'revoked_at', 'revoked_reason',
    ];

    protected $casts = [
        'active' => 'boolean',
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    public function isActive(): bool
    {
        return $this->active && $this->left_at === null && $this->revoked_at === null;
    }
}
