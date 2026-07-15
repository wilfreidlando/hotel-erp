<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cancellation policy.
 *
 * Vol.1 §Module 6:
 *   "Politique d'annulation : délai d'annulation gratuite, pénalité
 *    (pourcentage, montant fixe ou nombre de nuits), caractère
 *    remboursable ou non."
 *
 * Examples (15-year hotel manager vocabulary):
 *   - "Flexible 48h"     : free cancellation up to 48h before arrival
 *   - "Non-remboursable" : no refund, no questions
 *   - "Semi-flex 7j"     : 50% penalty if cancelled within 7 days
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code                              FLEXIBLE_48H, NON_REFUNDABLE, …
 * @property string $name
 * @property string|null $description
 * @property int    $free_cancellation_hours
 * @property string $penalty_type                       none | percent | fixed | nights
 * @property string $penalty_value
 * @property bool   $is_refundable
 * @property bool   $is_active
 */
class CancellationPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'cancellation_policies';

    public const PENALTY_NONE = 'none';
    public const PENALTY_PERCENT = 'percent';
    public const PENALTY_FIXED = 'fixed';
    public const PENALTY_NIGHTS = 'nights';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'free_cancellation_hours',
        'penalty_type',
        'penalty_value',
        'is_refundable',
        'is_active',
    ];

    protected $casts = [
        'free_cancellation_hours' => 'integer',
        'penalty_value' => 'decimal:2',
        'is_refundable' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Compute the penalty for a cancellation occurring $hoursBeforeArrival
     * hours before the check-in date. Returns a [type, value] tuple where
     * type matches the policy's penalty_type and value is the absolute
     * amount to charge (the caller multiplies by the rate to get the
     * final amount for percent/nights).
     */
    public function computePenalty(int $hoursBeforeArrival): array
    {
        if ($this->isWithinFreeWindow($hoursBeforeArrival) || $this->penalty_type === self::PENALTY_NONE) {
            return [self::PENALTY_NONE, '0'];
        }

        return [$this->penalty_type, (string) $this->penalty_value];
    }

    public function isWithinFreeWindow(int $hoursBeforeArrival): bool
    {
        return $hoursBeforeArrival >= $this->free_cancellation_hours;
    }
}
