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
 * Module 23 — Event (mariage, séminaire, banquet).
 */
class Event extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const KIND_WEDDING = 'WEDDING';
    public const KIND_SEMINAR = 'SEMINAR';
    public const KIND_BANQUET = 'BANQUET';
    public const KIND_RECEPTION = 'RECEPTION';
    public const KIND_CONFERENCE = 'CONFERENCE';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'events';

    protected $fillable = [
        'establishment_id', 'name', 'kind', 'starts_at', 'ends_at',
        'conference_room_ids', 'company_id', 'resource_ids',
        'contact_user_id', 'status', 'notes', 'total', 'currency',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'conference_room_ids' => 'array',
        'resource_ids' => 'array',
        'total' => 'decimal:2',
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
