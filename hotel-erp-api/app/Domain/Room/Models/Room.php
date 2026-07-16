<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

use App\Domain\Room\Exceptions\RoomNotAssignableException;
use App\Domain\Room\Models\SmokingPolicy;
use App\Domain\Room\Models\ViewType;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Room\Models\RoomStatusHistory;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A physical room / accommodation unit within an establishment.
 *
 * UUID v7 primary key (ADR-0003), soft deletes, tenant-scoped.
 * Lamport clock column (`lamport_seq`) supports Last-Write-Wins
 * conflict resolution in offline-first scenarios (ADR-0004).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string|null $room_category_id
 * @property string $number
 * @property int|null $floor
 * @property string|null $building
 * @property string|null $wing
 * @property float|null $area_sqm
 * @property int $max_occupancy
 * @property string $bed_type
 * @property string $status
 * @property string|null $blocked_reason
 * @property \Illuminate\Support\Carbon|null $blocked_until
 * @property string|null $notes
 * @property bool $created_offline
 * @property string|null $terminal_id
 * @property \Illuminate\Support\Carbon|null $synced_at
 * @property int $lamport_seq
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property bool $is_pmr_accessible
 * @property bool $is_hearing_impaired_friendly
 * @property bool $is_visual_impaired_friendly
 * @property array<string,mixed>|null $accessibility_notes
 * @property string $smoking_policy
 * @property string $view_type
 * @property string|null $connecting_room_id
 * @property array<int,array{type:string,count:int}>|null $bed_configuration
 * @property int|null $floor_plan_x
 * @property int|null $floor_plan_y
 * @property string $floor_plan_rotation
 * @property \Illuminate\Support\Carbon|null $last_housekeeping_at
 * @property int $housekeeping_minutes_required
 * @property bool $vip_only
 * @property int $open_maintenance_tickets
 * @property string $lifetime_revenue
 * @property \Illuminate\Support\Carbon|null $expected_return_at
 */
class Room extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;   // ADR-0007 — Room is the operational pivot, all mutations audited
    use SoftDeletes;

    protected $table = 'rooms';

    protected $fillable = [
        'establishment_id',
        'room_category_id',
        'number',
        'floor',
        'building',
        'wing',
        'area_sqm',
        'max_occupancy',
        'bed_type',
        'status',
        'blocked_reason',
        'blocked_until',
        'notes',
        'created_offline',
        'terminal_id',
        'synced_at',
        'lamport_seq',
        'is_pmr_accessible',
        'is_hearing_impaired_friendly',
        'is_visual_impaired_friendly',
        'accessibility_notes',
        'smoking_policy',
        'view_type',
        'connecting_room_id',
        'bed_configuration',
        'floor_plan_x',
        'floor_plan_y',
        'floor_plan_rotation',
        'last_housekeeping_at',
        'housekeeping_minutes_required',
        'vip_only',
        'open_maintenance_tickets',
        'lifetime_revenue',
        'expected_return_at',
    ];

    protected $casts = [
        'floor' => 'integer',
        'area_sqm' => 'float',
        'max_occupancy' => 'integer',
        'status' => RoomStatus::class,
        'bed_type' => RoomBedType::class,
        'smoking_policy' => SmokingPolicy::class,
        'view_type' => ViewType::class,
        'blocked_until' => 'datetime',
        'last_housekeeping_at' => 'datetime',
        'expected_return_at' => 'datetime',
        'created_offline' => 'boolean',
        'synced_at' => 'datetime',
        'lamport_seq' => 'integer',
        'is_pmr_accessible' => 'boolean',
        'is_hearing_impaired_friendly' => 'boolean',
        'is_visual_impaired_friendly' => 'boolean',
        'vip_only' => 'boolean',
        'accessibility_notes' => 'array',
        'bed_configuration' => 'array',
        'floor_plan_x' => 'integer',
        'floor_plan_y' => 'integer',
        'housekeeping_minutes_required' => 'integer',
        'open_maintenance_tickets' => 'integer',
        'lifetime_revenue' => 'decimal:2',
    ];

    // Default status for new rooms
    public const DEFAULT_STATUS = RoomStatus::VACANT_CLEAN;
    public const DEFAULT_BED_TYPE = RoomBedType::DOUBLE;

    /**
     * Override: use UUID v7 per ADR-0003.
     */
    public function newUniqueId(): string
    {
        return UuidV7::fresh();
    }

    /**
     * Relationship: the commercial category of this room.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'room_category_id');
    }

    /**
     * Relationship: the adjoining room (Vol.1 "Organisation
     * physique : chambre communicante"). Each connecting pair
     * points at the other.
     */
    public function connectingRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'connecting_room_id');
    }

    /**
     * Relationship: status-change history records.
     *
     * @return HasMany<RoomStatusHistory>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(RoomStatusHistory::class)->orderByDesc('changed_at');
    }

    /**
     * Is the room currently available for new guests?
     */
    public function isAvailable(): bool
    {
        return $this->status->isAvailable();
    }

    /**
     * Is the room currently occupied?
     */
    public function isOccupied(): bool
    {
        return $this->status->isOccupied();
    }

    /**
     * Is the room currently blocked (any type)?
     */
    public function isBlocked(): bool
    {
        return $this->status->isBlocked();
    }

    /**
     * Vol.1 §Module 2 Règle de gestion:
     *   "Une chambre en statut 'Sale' ou 'En maintenance' ne peut
     *    pas être attribuée à une nouvelle réservation."
     *
     * Returns the room when it CAN be assigned; throws otherwise.
     */
    public function assertAssignable(): self
    {
        if (! $this->status->isAssignable()) {
            throw new RoomNotAssignableException($this, $this->status);
        }
        return $this;
    }

    /**
     * Is the room currently in a status that allows assigning
     * to a new reservation?
     */
    public function isAssignable(): bool
    {
        return $this->status->isAssignable();
    }

    /**
     * Vol.1 §Module 2 Règle de gestion: requires a reason and
     * an expected return date to be moved to OUT_OF_ORDER.
     */
    public function requiresOutOfOrderJustification(): bool
    {
        return $this->status === RoomStatus::OUT_OF_ORDER
            && (empty($this->blocked_reason) || $this->expected_return_at === null);
    }

    /**
     * Accessibility summary for the booking engine filter (PMR).
     *
     * @return array<string,bool|string>
     */
    public function accessibilitySummary(): array
    {
        return [
            'pmr' => $this->is_pmr_accessible,
            'hearing_impaired' => $this->is_hearing_impaired_friendly,
            'visual_impaired' => $this->is_visual_impaired_friendly,
            'notes' => $this->accessibility_notes,
        ];
    }

    /**
     * Apply LWW merge: return true if incoming data is newer.
     * Uses lamport_seq as the tie-breaker; server timestamp as secondary.
     *
     * @param array{lamport_seq: int, updated_at: string} $incoming
     */
    public function isNewerThan(array $incoming): bool
    {
        if ($incoming['lamport_seq'] > $this->lamport_seq) {
            return true;
        }

        if ($incoming['lamport_seq'] === $this->lamport_seq) {
            return $incoming['updated_at'] > ($this->updated_at?->toDateTimeString() ?? '');
        }

        return false;
    }
}

