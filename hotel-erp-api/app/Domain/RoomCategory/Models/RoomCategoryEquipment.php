<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * Pivot table between RoomCategory and Equipment.
 *
 * Tenant-scoped (ADR-0002): every pivot row carries
 * `establishment_id`. The `BelongsToTenant` trait auto-fills it from
 * the active TenancyContext on `creating`; the matching PostgreSQL
 * RLS policy enforces it at the database layer. This protects the
 * pivot from direct DB access that would otherwise bypass the
 * Eloquent global scope on RoomCategory.
 *
 * @property string $room_category_id
 * @property int $equipment_id
 * @property string $establishment_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class RoomCategoryEquipment extends Pivot
{
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'room_category_equipment';

    public $incrementing = false;

    public $timestamps = true;

    protected $fillable = [
        'room_category_id',
        'equipment_id',
        'establishment_id',
    ];

    /**
     * @return BelongsTo<RoomCategory, RoomCategoryEquipment>
     */
    public function roomCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class);
    }

    /**
     * @return BelongsTo<Equipment, RoomCategoryEquipment>
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
