<?php

declare(strict_types=1);

namespace App\Domain\Rate\Models;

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
 * Module 8 — Yield rule (revenue management).
 *
 * Automatic adjustment of the base rate based on a trigger condition:
 *   OCCUPANCY_ABOVE              : raise when hotel is full
 *   OCCUPANCY_BELOW              : lower when demand is weak
 *   DAYS_BEFORE_ARRIVAL_BELOW   : last-minute discount
 *   DAYS_BEFORE_ARRIVAL_ABOVE   : early-bird premium
 *   LOS_ABOVE                    : long-stay incentive
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $name
 * @property array<int,string>|null $room_category_ids
 * @property string $condition_kind
 * @property string $condition_threshold
 * @property string $adjustment_kind
 * @property string $adjustment_value
 * @property int $priority
 * @property bool $is_active
 */
class YieldRule extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const CONDITION_OCCUPANCY_ABOVE = 'OCCUPANCY_ABOVE';
    public const CONDITION_OCCUPANCY_BELOW = 'OCCUPANCY_BELOW';
    public const CONDITION_DAYS_BEFORE_ARRIVAL_BELOW = 'DAYS_BEFORE_ARRIVAL_BELOW';
    public const CONDITION_DAYS_BEFORE_ARRIVAL_ABOVE = 'DAYS_BEFORE_ARRIVAL_ABOVE';
    public const CONDITION_LOS_ABOVE = 'LOS_ABOVE';

    public const ADJUSTMENT_PERCENT_INCREASE = 'PERCENT_INCREASE';
    public const ADJUSTMENT_PERCENT_DECREASE = 'PERCENT_DECREASE';
    public const ADJUSTMENT_AMOUNT_INCREASE = 'AMOUNT_INCREASE';
    public const ADJUSTMENT_AMOUNT_DECREASE = 'AMOUNT_DECREASE';

    protected $table = 'yield_rules';

    protected $fillable = [
        'establishment_id', 'name', 'room_category_ids',
        'condition_kind', 'condition_threshold',
        'adjustment_kind', 'adjustment_value', 'priority', 'is_active',
    ];

    protected $casts = [
        'room_category_ids' => 'array',
        // condition_threshold n'est pas un montant (occupation en %,
        // jours, nuits) — pas concerné par M8-É7.
        'condition_threshold' => 'decimal:2',
        // adjustment_value l'est parfois (AMOUNT_INCREASE/DECREASE) —
        // Chantier 28, même note que RatePlan::$casts.
        'adjustment_value' => 'decimal:4',
        'priority' => 'integer',
        'is_active' => 'boolean',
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
}
