<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

use App\Domain\Room\Exceptions\RoomNotAssignableException;
use App\Domain\Room\Exceptions\RoomNotSellableException;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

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
 * @property Carbon|null $blocked_until
 * @property string|null $notes
 * @property bool $created_offline
 * @property string|null $terminal_id
 * @property Carbon|null $synced_at
 * @property int $lamport_seq
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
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
 * @property Carbon|null $last_housekeeping_at
 * @property int $housekeeping_minutes_required
 * @property bool $vip_only
 * @property int $open_maintenance_tickets
 * @property string $lifetime_revenue
 * @property Carbon|null $expected_return_at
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
     * Phase 1 — Médias polymorphiques attachés à cette chambre.
     * La galerie vit dans `media_attachments` (polymorphe) avec
     * `subject_type = Room::class`. Filtrer par `kind` :
     *  - `kind = "photo"` : galerie de présentation
     *  - `kind = "plan"`  : plan d'étage cliquable (M2-19)
     *  - `kind = "evidence"` : photos d'incident/maintenance (M16)
     */
    public function media(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(
            \App\Domain\Media\Models\MediaAttachment::class,
            'subject',
        );
    }

    /**
     * Phase 3 — Équipement réel de la chambre (distinct de
     * `RoomCategory.equipment` qui est l'équipement type).
     */
    public function roomEquipment(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Domain\RoomEquipment\Models\RoomEquipment::class, 'room_id');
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
     * M3-É1 — Une chambre **sans catégorie** est invendable sans
     * signalement explicite. La règle métier M3-3 (une chambre
     * appartient à une seule catégorie à un instant donné) est
     * relâchée par le code (le FK est nullable) pour permettre la
     * création de la chambre avant la catégorie — mais la vente
     * doit être refusée tant que la catégorie n'est pas posée.
     *
     * Sémantique : `isSellable = isAssignable AND hasCategory`.
     */
    public function isSellable(): bool
    {
        return $this->status->isAssignable() && $this->room_category_id !== null;
    }

    /**
     * M3-É1 — helper. La chambre n'a pas de catégorie assignée.
     * Cas typique : chambre fraîchement créée en attendant que la
     * catégorie M3 soit configurée.
     */
    public function isWithoutCategory(): bool
    {
        return $this->room_category_id === null;
    }

    /**
     * M2-É5 — Indisponibilité **temporaire** : la chambre reste
     * comptée dans le parc vendable mais n'est pas attribuable
     * maintenant. Pannes courtes, maintenance légère, blocage
     * commercial, etc. Cas typique : `OUT_OF_SERVICE`.
     *
     * Distinction sémantique avec `isPermanentlyUnavailable()`
     * (cf. ADR-0046 §3.3 — distinction documentée en M2-9) :
     * une chambre temporairement indisponible **espère** revenir ;
     * une chambre définitivement indisponible ne l'espère plus.
     * Impact BI : la première reste dans le calcul du taux
     * d'occupation et du RevPAR (parfois au dénominateur avec un
     * flag, parfois hors selon la convention de l'établissement) ;
     * la seconde en sort.
     */
    public function isTemporarilyUnavailable(): bool
    {
        return $this->status === RoomStatus::OUT_OF_SERVICE
            || $this->status === RoomStatus::BLOCKED;
    }

    /**
     * M2-É5 — Indisponibilité **permanente** : la chambre est
     * retirée de l'inventaire vendable et ne sera plus jamais
     * attribuée. Cas typique : `OUT_OF_ORDER` (travaux de
     * longue durée, désaffectation). Le `expected_return_at`
     * n'est pas attendu — la chambre n'est pas « en attente de
     * retour », elle est sortie de l'inventaire.
     */
    public function isPermanentlyUnavailable(): bool
    {
        return $this->status === RoomStatus::OUT_OF_ORDER;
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
     * M3-É1 — variante stricte de `assertAssignable` : la chambre
     * doit être à la fois attribuable **et** avoir une catégorie
     * M3 assignée. À utiliser dans le moteur de réservation
     * (M9) et la distribution (M10) — toute chambre sans
     * catégorie est exclue du stock vendable, sans exception.
     */
    public function assertSellable(): self
    {
        if (! $this->isSellable()) {
            throw new RoomNotSellableException(
                $this,
                $this->status,
                $this->isWithoutCategory(),
            );
        }

        return $this;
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
     * @param  array{lamport_seq: int, updated_at: string}  $incoming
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
