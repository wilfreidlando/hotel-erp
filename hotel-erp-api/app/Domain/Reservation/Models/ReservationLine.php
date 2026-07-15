<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Models;

use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 9 — Reservation line (Vol.1 §Module 9).
 *
 * One reservation line = one physical room × one date range. Lines
 * are the operational unit: housekeeping, room assignment, transfer
 * and early departure all target a line, not the master reservation.
 *
 * The `room_id` is NULLable because a reservation can be CONFIRMED
 * without a specific room yet — the room is attached at check-in
 * (or earlier if pre-assigned by the revenue manager).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $reservation_id
 * @property string|null $room_id
 * @property string|null $room_category_id
 * @property string|null $guest_full_name
 * @property int $adults
 * @property int $children
 * @property int $infants
 * @property \Illuminate\Support\Carbon $check_in_date
 * @property \Illuminate\Support\Carbon $check_out_date
 * @property int $nights
 * @property string $nightly_rate
 * @property string $line_total
 * @property string $currency
 * @property string $status
 * @property bool $hk_dirty
 * @property \Illuminate\Support\Carbon|null $hk_completed_at
 * @property string|null $notes
 * @property bool $created_offline
 * @property string|null $terminal_id
 * @property \Illuminate\Support\Carbon|null $synced_at
 * @property int $lamport_seq
 */
class ReservationLine extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'reservation_lines';

    protected $fillable = [
        'id',
        'establishment_id',
        'reservation_id',
        'room_id',
        'room_category_id',
        'guest_full_name',
        'adults',
        'children',
        'infants',
        'check_in_date',
        'check_out_date',
        'nights',
        'nightly_rate',
        'line_total',
        'currency',
        'status',
        'hk_dirty',
        'hk_completed_at',
        'notes',
        'created_offline',
        'terminal_id',
        'synced_at',
        'lamport_seq',
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'nights' => 'integer',
        'adults' => 'integer',
        'children' => 'integer',
        'infants' => 'integer',
        'nightly_rate' => 'decimal:2',
        'line_total' => 'decimal:2',
        'hk_dirty' => 'boolean',
        'hk_completed_at' => 'datetime',
        'synced_at' => 'datetime',
        'lamport_seq' => 'integer',
        'created_offline' => 'boolean',
    ];

    /**
     * Override: use UUID v7 per ADR-0003.
     */
    public function newUniqueId(): string
    {
        return UuidV7::fresh();
    }

    /**
     * The parent reservation.
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    /**
     * The physical room assigned to this line.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * The booked category (may differ from the room's physical
     * category when an upgrade rule fired).
     */
    public function roomCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'room_category_id');
    }

    /**
     * Is a physical room attached to this line?
     */
    public function hasRoomAssigned(): bool
    {
        return $this->room_id !== null;
    }
}
