<?php

declare(strict_types=1);

namespace App\Domain\Rate\Models;

use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 8 — Rate plan (Vol.1 §Module 8).
 *
 * Commercial pricing strategy an establishment sells. A plan
 * carries a `base_rate` (per night, per default room category)
 * and a set of restrictions; the pricing engine looks up an
 * optional override in {@see DailyRate} for a specific
 * (date, room_category) pair.
 *
 * UUID v7 primary key (ADR-0003), soft deletes, tenant-scoped.
 * A plan is linked to one or more {@see RoomCategory} through
 * the `rate_plan_room_categories` pivot and has many
 * {@see DailyRate} overrides.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string $type
 * @property string $base_rate
 * @property string $currency
 * @property \Illuminate\Support\Carbon $valid_from
 * @property \Illuminate\Support\Carbon|null $valid_to
 * @property int $min_stay
 * @property int $max_stay
 * @property bool $closed_to_arrival
 * @property bool $closed_to_departure
 * @property int $min_advance_days
 * @property int $max_advance_days
 * @property array<string,mixed> $restrictions
 * @property bool $is_active
 * @property string|null $description
 * @property bool $is_public
 * @property bool $is_sellable_on_ota
 * @property bool $includes_breakfast
 * @property string|null $cancellation_policy_id
 * @property string|null $guarantee_policy_id
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */
class RatePlan extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'rate_plans';

    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * Chantier 28 — M8-20/D-078 : cycle de vie brouillon → actif →
     * archivé. Remplace le mécanisme `is_published`/`published_at`
     * qui référençait des colonnes inexistantes (M8-É9). Un tarif
     * n'est proposable à la vente (sélecteur de réservation) que
     * `STATUS_ACTIVE` — jamais réglable directement par le client,
     * seules `PublishRatePlanAction`/`ArchiveRatePlanAction` y
     * touchent.
     */
    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'id',
        'establishment_id',
        'code',
        'name',
        'type',
        'base_rate',
        'currency',
        'valid_from',
        'valid_to',
        'min_stay',
        'max_stay',
        'closed_to_arrival',
        'closed_to_departure',
        'min_advance_days',
        'max_advance_days',
        'restrictions',
        'is_active',
        'description',
        'is_public',
        'is_sellable_on_ota',
        'includes_breakfast',
        'cancellation_policy_id',
        'guarantee_policy_id',
        'status',
    ];

    protected $casts = [
        // Chantier 28 — M8-É7 : l'échelle fixe à 2 décimales contredisait
        // M8-16/M8-17 pour toute devise n'en portant pas exactement 2 (le
        // XAF n'en porte aucune). La colonne (`numeric(12,4)`) porte déjà
        // la précision réelle ; le cast la respecte enfin. Le nombre de
        // décimales à AFFICHER reste dérivé de `Currency::decimal_places`
        // côté ressource/front (patron déjà en place depuis le Chantier 3),
        // jamais de ce cast.
        'base_rate' => 'decimal:4',
        'valid_from' => 'date',
        'valid_to' => 'date',
        'min_stay' => 'integer',
        'max_stay' => 'integer',
        'closed_to_arrival' => 'boolean',
        'closed_to_departure' => 'boolean',
        'min_advance_days' => 'integer',
        'max_advance_days' => 'integer',
        'restrictions' => 'array',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
        'is_sellable_on_ota' => 'boolean',
        'includes_breakfast' => 'boolean',
    ];

    /**
     * Override: use UUID v7 per ADR-0003.
     */
    public function newUniqueId(): string
    {
        return UuidV7::fresh();
    }

    /**
     * Room categories this plan is sold for.
     *
     * @return BelongsToMany<RoomCategory>
     */
    public function roomCategories(): BelongsToMany
    {
        return $this->belongsToMany(RoomCategory::class, 'rate_plan_room_categories')
            ->withPivot('id', 'establishment_id')
            ->withTimestamps();
    }

    /**
     * Per-day price overrides for this plan.
     *
     * @return HasMany<DailyRate>
     */
    public function dailyRates(): HasMany
    {
        return $this->hasMany(DailyRate::class);
    }

    /**
     * Typed accessor for the {@see $type} string column.
     */
    public function typeEnum(): RatePlanType
    {
        return RatePlanType::from($this->type);
    }

    /**
     * Is the plan currently within its validity window?
     */
    public function isValidOn(\DateTimeInterface $date): bool
    {
        if ($date < $this->valid_from) {
            return false;
        }
        if ($this->valid_to !== null && $date > $this->valid_to) {
            return false;
        }
        return true;
    }

    /**
     * Does a stay of `nights` nights fall inside the
     * length-of-stay restrictions? Vol.1 §Module 8 rule.
     */
    public function acceptsLengthOfStay(int $nights): bool
    {
        return $nights >= $this->min_stay && $nights <= $this->max_stay;
    }

    /**
     * M8-20/D-078 — un tarif n'est proposable à la vente (sélecteur de
     * réservation, moteur de réservation) qu'à l'état `active`.
     */
    public function isPublished(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * M8-2 — les deux politiques obligatoires avant publication.
     */
    public function hasRequiredPolicies(): bool
    {
        return $this->cancellation_policy_id !== null && $this->guarantee_policy_id !== null;
    }
}
