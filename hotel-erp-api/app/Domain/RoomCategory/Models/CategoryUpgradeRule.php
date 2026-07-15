<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sur-classification rule between two room categories.
 *
 * Vol.1 §Module 3:
 *   "Règles de sur-classification (upgrade) et de rétrogradation
 *    entre catégories"
 *   "Lorsqu'une catégorie est complète, le moteur de réservation
 *    propose automatiquement un upgrade si disponible."
 *
 * Surcharge types:
 *   - fixed:      a flat amount added to the rate
 *   - percent:    a percentage of the base rate
 *   - per_night:  applied per night of the stay
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $from_category_id
 * @property string $to_category_id
 * @property string $surcharge_type
 * @property string $surcharge_value
 * @property bool   $auto_propose
 * @property int    $priority
 * @property bool   $is_active
 */
class CategoryUpgradeRule extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'category_upgrade_rules';

    public const SURCHARGE_FIXED = 'fixed';
    public const SURCHARGE_PERCENT = 'percent';
    public const SURCHARGE_PER_NIGHT = 'per_night';

    protected $fillable = [
        'establishment_id',
        'from_category_id',
        'to_category_id',
        'surcharge_type',
        'surcharge_value',
        'auto_propose',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'surcharge_value' => 'decimal:2',
        'auto_propose' => 'boolean',
        'priority' => 'integer',
        'is_active' => 'boolean',
    ];

    public function fromCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'from_category_id');
    }

    public function toCategory(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'to_category_id');
    }

    /**
     * Compute the surcharge in absolute currency for a given
     * base rate and number of nights.
     */
    public function computeSurcharge(string $baseRate, int $nights): string
    {
        $base = (float) $baseRate;
        $value = (float) $this->surcharge_value;
        return match ($this->surcharge_type) {
            self::SURCHARGE_PERCENT => number_format($base * ($value / 100), 2, '.', ''),
            self::SURCHARGE_PER_NIGHT => number_format($value * $nights, 2, '.', ''),
            default => number_format($value, 2, '.', ''),
        };
    }
}
