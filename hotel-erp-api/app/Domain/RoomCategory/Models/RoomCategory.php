<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Models;

use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomBedType;
use App\Domain\Room\Models\ViewType;
use App\Domain\RoomCategory\Models\RoomCategoryEquipment;
use App\Domain\RoomCategory\Models\RoomCategoryPhoto;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;

/**
 * Room category: the commercial type of a room (e.g., Standard,
 * Deluxe, Suite, Family Room). Each category holds a base rate,
 * standard capacity, and a set of associated equipment.
 *
 * UUID v7 primary key (ADR-0003), soft deletes, tenant-scoped.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $name
 * @property string|null $description
 * @property string|null $commercial_description
 * @property int $standard_capacity
 * @property numeric $base_rate
 * @property array<string>|null $photos
 * @property string $status
 * @property int $lamport_seq
 * @property string $bed_type
 * @property int $max_occupancy
 * @property int $max_adults
 * @property int $max_children
 * @property string $extra_person_rate
 * @property string $child_rate
 * @property string $default_view
 * @property array<int,string>|null $view_types
 * @property int $available_rooms
 * @property int $total_rooms
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */
class RoomCategory extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'room_categories';

    protected $fillable = [
        'establishment_id',
        'name',
        'description',
        'commercial_description',
        'standard_capacity',
        'base_rate',
        'photos',
        'status',
        'lamport_seq',
        'bed_type',
        'max_occupancy',
        'max_adults',
        'max_children',
        'extra_person_rate',
        'child_rate',
        'default_view',
        'view_types',
        'available_rooms',
        'total_rooms',
    ];

    protected $casts = [
        'photos' => 'array',
        'standard_capacity' => 'integer',
        'base_rate' => 'decimal:2',
        'lamport_seq' => 'integer',
        'max_occupancy' => 'integer',
        'max_adults' => 'integer',
        'max_children' => 'integer',
        'extra_person_rate' => 'decimal:2',
        'child_rate' => 'decimal:2',
        'view_types' => 'array',
        'available_rooms' => 'integer',
        'total_rooms' => 'integer',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    /**
     * Override: use UUID v7 per ADR-0003.
     *
     * @return string
     */
    public function newUniqueId(): string
    {
        return UuidV7::fresh();
    }

    /**
     * The establishment this category belongs to.
     *
     * @return BelongsTo<Establishment, RoomCategory>
     */
    public function establishment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    /**
     * Pivot: equipment associated with this category.
     *
     * @return BelongsToMany<Equipment>
     */
    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'room_category_equipment')
            ->using(RoomCategoryEquipment::class)
            ->withPivot('establishment_id')
            ->withTimestamps();
    }

    /**
     * Attach equipment to this category, auto-filling establishment_id
     * on each pivot row from $this->establishment_id. This bypasses
     * the BelongsToTenant trait dependency on TenancyContext for unit
     * tests that don't bootstrap the middleware.
     */
    public function attachEquipment(mixed $ids, array $extra = []): void
    {
        // Normalize input: a single ID, a Collection, or an array of IDs.
        if ($ids instanceof \Illuminate\Support\Collection) {
            $ids = $ids->all();
        } else {
            $ids = Arr::wrap($ids);
        }

        $now = now();
        $rows = array_map(fn ($id) => [
            'room_category_id' => $this->id,
            'equipment_id' => $id,
            'establishment_id' => $this->establishment_id,
            'created_at' => $now,
            'updated_at' => $now,
        ] + $extra, $ids);

        \DB::table('room_category_equipment')->insert($rows);
    }

    /**
     * Photos for this category.
     *
     * @return HasMany<RoomCategoryPhoto>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(RoomCategoryPhoto::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
