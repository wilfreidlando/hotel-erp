<?php

declare(strict_types=1);

namespace App\Domain\Rate\Models;

use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Module 8 — Per-day rate override (Vol.1 §Module 8).
 *
 * Optional override of {@see RatePlan::$base_rate} for a
 * specific (room_category, rate_date) combination. When the
 * pricing engine evaluates a night, it picks the matching
 * DailyRate row if one exists, otherwise it falls back to
 * the parent plan's base_rate.
 *
 * `establishment_id` is denormalised on this row for direct
 * RLS scoping without joining to the parent rate_plans.
 *
 * @property string $id
 * @property string $rate_plan_id
 * @property string $room_category_id
 * @property string $establishment_id
 * @property \Illuminate\Support\Carbon $rate_date
 * @property string $price
 * @property string $currency
 * @property array<string,mixed> $metadata
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class DailyRate extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'daily_rates';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'rate_plan_id',
        'room_category_id',
        'establishment_id',
        'rate_date',
        'price',
        'currency',
        'metadata',
    ];

    protected $casts = [
        'rate_date' => 'date',
        // Chantier 28 — M8-É7 : voir la même note sur RatePlan::$casts.
        'price' => 'decimal:4',
        'metadata' => 'array',
    ];

    /**
     * Override: use UUID v7 per ADR-0003.
     */
    public function newUniqueId(): string
    {
        return UuidV7::fresh();
    }

    /**
     * The parent rate plan.
     */
    public function ratePlan(): BelongsTo
    {
        return $this->belongsTo(RatePlan::class);
    }

    /**
     * The room category this override applies to.
     */
    public function roomCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class);
    }
}
