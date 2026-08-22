<?php

declare(strict_types=1);

namespace App\Domain\Guest\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une ligne d'appartenance : la fiche `guest_id` (d'un établissement
 * donné) fait partie du cluster de correspondance `cluster_id`
 * (Module 24, D-009/D-035). Voir {@see GuestCorrespondenceCluster}
 * pour le statut et la trace de validation — cette table ne porte
 * que le rattachement.
 */
class GuestCorrespondence extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'guest_correspondences';

    protected $fillable = [
        'cluster_id', 'group_id', 'guest_id', 'establishment_id',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function cluster(): BelongsTo
    {
        return $this->belongsTo(GuestCorrespondenceCluster::class, 'cluster_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }
}
