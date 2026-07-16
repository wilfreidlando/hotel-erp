<?php

declare(strict_types=1);

namespace App\Domain\Services\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 21 — Spa resource (room, pool, gym).
 */
class SpaResource extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const KIND_MASSAGE_ROOM = 'MASSAGE_ROOM';
    public const KIND_FACIAL_ROOM = 'FACIAL_ROOM';
    public const KIND_POOL = 'POOL';
    public const KIND_GYM = 'GYM';
    public const KIND_YOGA_STUDIO = 'YOGA_STUDIO';

    protected $table = 'spa_resources';

    protected $fillable = [
        'establishment_id', 'name', 'kind', 'capacity', 'is_active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }
}
