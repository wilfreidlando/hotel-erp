<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Module 24 — Annuaire de correspondance (D-009, D-035).
 *
 * Déclare que plusieurs fiches client d'établissements différents
 * du même groupe désignent la même personne physique. Ne contient
 * **aucune donnée client** (M24-2) — uniquement des références et
 * une trace de validation. Un cluster PROPOSED n'accorde aucun droit
 * de lecture supplémentaire (M24-3) ; seul CONFIRMED matérialise la
 * correspondance pour la vue Guest 360°.
 */
class GuestCorrespondenceCluster extends Model
{
    use HasFactory;
    use HasUuids;

    public const STATUS_PROPOSED = 'PROPOSED';
    public const STATUS_CONFIRMED = 'CONFIRMED';
    public const STATUS_REJECTED = 'REJECTED';

    public const MATCHED_ON_ID_DOCUMENT = 'ID_DOCUMENT';
    public const MATCHED_ON_EMAIL = 'EMAIL';
    public const MATCHED_ON_PHONE = 'PHONE';
    public const MATCHED_ON_NAME_DOB = 'NAME_DOB';

    protected $table = 'guest_correspondence_clusters';

    protected $fillable = [
        'group_id', 'status', 'matched_on', 'proposed_at',
        'validated_by_user_id', 'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'proposed_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(GuestCorrespondence::class, 'cluster_id');
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }
}
