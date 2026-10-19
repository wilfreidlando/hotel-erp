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
 * @property string|null $early_checkin_fee_percent     D-102a — fallback % (null = mode horaire)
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
        'early_checkin_fee_percent',
        'late_checkout_grace_hours',
        'late_checkout_fee_per_hour',
        'late_checkout_fee_percent',
        'is_active',
    ];

    protected $casts = [
        'early_checkin_grace_hours' => 'integer',
        'early_checkin_fee' => 'decimal:2',
        'early_checkin_fee_percent' => 'decimal:2',
        'late_checkout_grace_hours' => 'integer',
        'late_checkout_fee_per_hour' => 'decimal:2',
        'late_checkout_fee_percent' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Resolve the early-check-in fee for a given arrival hour.
     *
     * Returns 0 within the grace period or after the standard time,
     * otherwise a flat fee or a percent-based surcharge on the nightly
     * rate. Caller passes the nightly rate in cents for the percent
     * calculation.
     *
     * @param  int   $arrivalHour    0-23, the hour the guest arrives
     * @param  int   $nightlyRateCents The first-night rate in cents
     * @return int  Fee in cents (>= 0)
     */
    public function computeEarlyCheckinFeeCents(int $arrivalHour, int $nightlyRateCents): int
    {
        $standardHour = (int) substr($this->standard_checkin_time, 0, 2);
        if ($arrivalHour >= $standardHour) {
            return 0; // on time or after standard
        }
        $hoursEarly = $standardHour - $arrivalHour;
        if ($hoursEarly <= $this->early_checkin_grace_hours) {
            return 0;
        }
        if ((float) $this->early_checkin_fee > 0) {
            return (int) round(((float) $this->early_checkin_fee) * 100);
        }
        // D-102a — Bug B4 : le fallback lisait `late_checkout_fee_percent`
        // (copier-coller non corrigé). Le bon champ est
        // `early_checkin_fee_percent`. Null = mode horaire uniquement,
        // retourne 0 (pas de fee % sur arrivée anticipée).
        if ((float) ($this->early_checkin_fee_percent ?? 0) > 0) {
            return (int) round($nightlyRateCents * ((float) $this->early_checkin_fee_percent / 100));
        }
        return 0;
    }

    /**
     * Resolve the late-check-out fee for a given departure hour.
     *
     * @param  int   $departureHour  0-23, the hour the guest leaves
     * @param  int   $nightlyRateCents Reference rate in cents for percent calc
     * @return int  Fee in cents (>= 0)
     */
    public function computeLateCheckoutFeeCents(int $departureHour, int $nightlyRateCents): int
    {
        $standardHour = (int) substr($this->standard_checkout_time, 0, 2);
        if ($departureHour <= $standardHour) {
            return 0;
        }
        $hoursLate = $departureHour - $standardHour;
        if ($hoursLate <= $this->late_checkout_grace_hours) {
            return 0;
        }
        if ((float) $this->late_checkout_fee_per_hour > 0) {
            return $hoursLate * (int) round(((float) $this->late_checkout_fee_per_hour) * 100);
        }
        if ((float) $this->late_checkout_fee_percent > 0) {
            return (int) round($nightlyRateCents * ((float) $this->late_checkout_fee_percent / 100));
        }
        return 0;
    }
}
