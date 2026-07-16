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
 * Module 22 — Conference booking (room + slot reserved for a client).
 */
class ConferenceBooking extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_PROVISIONAL = 'provisional';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'conference_bookings';

    protected $fillable = [
        'establishment_id', 'room_id', 'reservation_id', 'event_id',
        'company_id', 'company_name', 'status', 'starts_at', 'ends_at',
        'expected_attendees', 'layout', 'catering_package_ids',
        'folio_id', 'total', 'currency', 'notes',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'expected_attendees' => 'integer',
        'catering_package_ids' => 'array',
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

    public function room(): BelongsTo
    {
        return $this->belongsTo(ConferenceRoom::class, 'room_id');
    }
}
