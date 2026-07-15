<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Early check-in / late check-out policy.
 *
 * Vol.1 §Module 6:
 *   "Politique d'early check-in / late check-out : horaires
 *    standards, conditions et suppléments de dépassement."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string $standard_checkin_time
 * @property string $standard_checkout_time
 * @property int    $early_checkin_grace_hours
 * @property string $early_checkin_fee
 * @property int    $late_checkout_grace_hours
 * @property string $late_checkout_fee_per_hour
 * @property string $late_checkout_fee_percent
 * @property bool   $is_active
 */
class EarlyLatePolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'early_late_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'standard_checkin_time',
        'standard_checkout_time',
        'early_checkin_grace_hours',
        'early_checkin_fee',
        'late_checkout_grace_hours',
        'late_checkout_fee_per_hour',
        'late_checkout_fee_percent',
        'is_active',
    ];

    protected $casts = [
        'early_checkin_grace_hours' => 'integer',
        'early_checkin_fee' => 'decimal:2',
        'late_checkout_grace_hours' => 'integer',
        'late_checkout_fee_per_hour' => 'decimal:2',
        'late_checkout_fee_percent' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
