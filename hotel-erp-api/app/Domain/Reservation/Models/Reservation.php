<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Models;

use App\Domain\Rate\Models\RatePlan;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 9 — Reservation master (Vol.1 §Module 9).
 *
 * PMS pivot. Every operational flow — check-in, check-out, folio,
 * housekeeping, POS, accounting, channel manager — hangs off a row
 * here. Spec mandates a master/line pattern:
 *
 *   - `is_master = TRUE`  : top-level booking (a group or a single
 *                            stay). Has N child {@see ReservationLine}.
 *   - `is_master = FALSE` : a shared-stay sub-row tied to a master
 *                            via `parent_reservation_id`. Allows one
 *                            folio per room/guest inside a group.
 *
 * UUID v7 PK (ADR-0003), tenant-scoped, soft deletes, offline-first
 * with `lamport_seq` (ADR-0004) for LWW conflict resolution. The
 * `idempotency_key` column is the client-generated UUID used by
 * {@see CreateReservationAction} to dedupe duplicate inserts from
 * offline retries.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string|null $parent_reservation_id
 * @property bool $is_master
 * @property string $reference
 * @property string $source
 * @property string|null $channel
 * @property string|null $guest_id
 * @property string $guest_full_name
 * @property string|null $guest_email
 * @property string|null $guest_phone
 * @property string $guest_locale
 * @property string|null $guest_country_code
 * @property \Illuminate\Support\Carbon $check_in_date
 * @property \Illuminate\Support\Carbon $check_out_date
 * @property int $nights
 * @property int $adults
 * @property int $children
 * @property array<int,int>|null $child_ages          un âge par enfant, même longueur que `children`
 * @property int $infants
 * @property string|null $room_category_id
 * @property string|null $rate_plan_id
 * @property string $total_amount
 * @property string $tax_amount
 * @property string $currency
 * @property string $status
 * @property string|null $guarantee_type
 * @property string|null $guarantee_reference
 * @property \Illuminate\Support\Carbon|null $guarantee_taken_at
 * @property string|null $guarantee_waived_by_user_id
 * @property string|null $guarantee_waiver_reason
 * @property \Illuminate\Support\Carbon|null $guarantee_waived_at
 * @property string|null $blacklist_waived_by_user_id
 * @property string|null $blacklist_waiver_reason
 * @property \Illuminate\Support\Carbon|null $blacklist_waived_at
 * @property string|null $special_requests
 * @property array<string,mixed> $metadata
 * @property string|null $created_by_user_id
 * @property string|null $confirmed_by_user_id
 * @property \Illuminate\Support\Carbon|null $confirmed_at
 * @property string|null $cancelled_by_user_id
 * @property \Illuminate\Support\Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property bool $created_offline
 * @property string|null $terminal_id
 * @property \Illuminate\Support\Carbon|null $synced_at
 * @property int $lamport_seq
 * @property string|null $idempotency_key
 */
class Reservation extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'reservations';

    protected $fillable = [
        'id',
        'establishment_id',
        'parent_reservation_id',
        'is_master',
        'reference',
        'source',
        'channel',
        'guest_id',
        'partner_id',
        'guest_full_name',
        'guest_email',
        'guest_phone',
        'guest_locale',
        'guest_country_code',
        'check_in_date',
        'check_out_date',
        'nights',
        'adults',
        'children',
        'child_ages',
        'infants',
        'room_category_id',
        'rate_plan_id',
        'total_amount',
        'tax_amount',
        'currency',
        'status',
        'guarantee_type',
        'guarantee_reference',
        'guarantee_taken_at',
        'guarantee_waived_by_user_id',
        'guarantee_waiver_reason',
        'guarantee_waived_at',
        'blacklist_waived_by_user_id',
        'blacklist_waiver_reason',
        'blacklist_waived_at',
        'special_requests',
        'metadata',
        'created_by_user_id',
        'confirmed_by_user_id',
        'confirmed_at',
        'cancelled_by_user_id',
        'cancelled_at',
        'cancellation_reason',
        'created_offline',
        'terminal_id',
        'synced_at',
        'lamport_seq',
        'idempotency_key',
    ];

    protected $casts = [
        'is_master' => 'boolean',
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'nights' => 'integer',
        'adults' => 'integer',
        'children' => 'integer',
        'child_ages' => 'array',
        'infants' => 'integer',
        'status' => ReservationStatus::class,
        'guarantee_taken_at' => 'datetime',
        'guarantee_waived_at' => 'datetime',
        'blacklist_waived_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'synced_at' => 'datetime',
        'lamport_seq' => 'integer',
        'created_offline' => 'boolean',
        'metadata' => 'array',
        'total_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
    ];

    /**
     * Override: use UUID v7 per ADR-0003.
     */
    public function newUniqueId(): string
    {
        return UuidV7::fresh();
    }

    /**
     * Relationship: the master reservation when this row is a shared
     * sub-stay (group booking).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_reservation_id');
    }

    /**
     * Relationship: child reservations attached to this master.
     *
     * ADR-0063 — named `childReservations()`, never bare `children()` :
     * `Reservation.children` is already a real column (le nombre
     * d'enfants occupants). `$reservation->children` (accès magique,
     * sans parenthèses) lirait silencieusement cette colonne — un
     * entier — au lieu de la relation, faisant échouer tout `foreach`
     * avec une erreur PHP peu explicite. Cette collision existait
     * déjà dans le schéma avant ce chantier (le nom `children()`
     * avait été anticipé mais jamais exercé, donc jamais découvert) ;
     * corrigée en la renommant, aucun autre appelant dans le dépôt.
     *
     * @return HasMany<Reservation>
     */
    public function childReservations(): HasMany
    {
        return $this->hasMany(self::class, 'parent_reservation_id');
    }

    /**
     * Relationship: per-room/per-guest lines.
     *
     * @return HasMany<ReservationLine>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(ReservationLine::class);
    }

    /**
     * One-to-many to the operational folios (HOTFIX-CHECKLIST.md#c1).
     * In V1, one reservation has at most one folio (unique
     * constraint on (establishment_id, reservation_id)) but the
     * relation is a HasMany for forward-compatibility (split-billing,
     * group bookings).
     */
    public function folios(): HasMany
    {
        return $this->hasMany(\App\Domain\Folio\Models\Folio::class);
    }

    /**
     * Relationship: the rate plan applied at booking time.
     */
    public function ratePlan(): BelongsTo
    {
        return $this->belongsTo(RatePlan::class, 'rate_plan_id');
    }

    /**
     * Relationship: the booked room category.
     */
    public function roomCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'room_category_id');
    }

    /**
     * Chantier 14 (M12-4) — le partenaire B2B rattaché, s'il en existe
     * un. Les réservations rattachées à un partenaire appliquent
     * automatiquement les conditions de son contrat actif.
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Partner\Models\Partner::class);
    }

    /**
     * Chantier 24 — M9-É19 : les réservations dont le statut occupe
     * effectivement une chambre (source unique : {@see ReservationStatus::holdsRoom()}).
     */
    public function scopeHoldingRoom(Builder $query): Builder
    {
        return $query->whereIn('status', ReservationStatus::holdingRoomValues());
    }

    /**
     * Typed accessor for the status column.
     */
    public function statusEnum(): ReservationStatus
    {
        return $this->status instanceof ReservationStatus
            ? $this->status
            : ReservationStatus::from((string) $this->status);
    }

    /**
     * Number of rooms currently expected (sum of master + child lines
     * that have not been CANCELLED). Useful for group bookings.
     */
    public function expectedRoomCount(): int
    {
        return $this->lines()
            ->whereNotIn('status', ['CANCELLED', 'NO_SHOW'])
            ->count();
    }

    /**
     * Apply LWW merge: return true if incoming data is newer.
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

    /**
     * Has a guarantee been captured for this reservation?
     */
    public function isGuaranteed(): bool
    {
        return $this->statusEnum() === ReservationStatus::GUARANTEED
            || $this->guarantee_type !== null;
    }

    /**
     * Is the guest currently in-house (i.e. physically occupying a
     * room)?
     */
    public function isInHouse(): bool
    {
        return $this->statusEnum() === ReservationStatus::CHECKED_IN;
    }
}
