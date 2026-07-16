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
 * Module 21 — Spa booking (slot reserved for a guest).
 *
 * State machine:
 *   scheduled → confirmed → in_progress → completed
 *            ↘ cancelled | no_show
 *
 * Auto-posts to the folio on completion.
 */
class SpaBooking extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_NO_SHOW = 'no_show';

    protected $table = 'spa_bookings';

    protected $fillable = [
        'establishment_id', 'service_id', 'practitioner_id', 'resource_id',
        'reservation_id', 'guest_id', 'guest_name',
        'scheduled_at', 'scheduled_end_at', 'status', 'folio_id',
        'total', 'currency', 'notes',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'scheduled_end_at' => 'datetime',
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

    public function service(): BelongsTo
    {
        return $this->belongsTo(SpaService::class, 'service_id');
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(SpaPractitioner::class, 'practitioner_id');
    }
}
