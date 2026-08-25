<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Children & extra beds policy.
 *
 * Vol.1 §Module 6:
 *   "Politique enfants & lits supplémentaires : âge de gratuité,
 *    tarif enfant, nombre maximal de lits d'appoint par chambre."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property int    $free_age_threshold                 children under this age are free
 * @property int    $child_age_max                       upper bound of "child" bracket
 * @property string $child_rate_percent                  % of adult rate
 * @property int    $max_extra_beds_per_room
 * @property string $extra_bed_cost
 * @property bool   $is_active
 */
class ChildrenPolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'children_policies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'free_age_threshold',
        'child_age_max',
        'child_rate_percent',
        'max_extra_beds_per_room',
        'extra_bed_cost',
        'is_active',
    ];

    protected $casts = [
        'free_age_threshold' => 'integer',
        'child_age_max' => 'integer',
        'child_rate_percent' => 'decimal:2',
        'max_extra_beds_per_room' => 'integer',
        'extra_bed_cost' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function isFree(int $age): bool
    {
        return $age < $this->free_age_threshold;
    }

    public function isChild(int $age): bool
    {
        return $age >= $this->free_age_threshold && $age <= $this->child_age_max;
    }

    /**
     * Chantier 30 — M9/M8, jusqu'ici jamais appelée. Un enfant sous
     * `free_age_threshold` est gratuit ; entre le seuil et
     * `child_age_max` (inclus) paie `child_rate_percent` % du tarif
     * adulte de la nuit ; au-delà de `child_age_max` est traité comme
     * un adulte (aucune remise) — l'appelant ne doit donc pas
     * l'inclure dans ce calcul, seulement dans l'occupation.
     *
     * Échelle à 4 décimales (`CALC_SCALE`), cohérente avec
     * `QuoteReservationAction`/`CalculateRateAction` — l'arrondi final
     * au multiple de 25 (XAF) ou à la devise reste réservé à M30.
     */
    public function childSurchargeForNight(int $age, string $adultNightlyRate): string
    {
        if ($this->isFree($age)) {
            return '0.0000';
        }

        if (! $this->isChild($age)) {
            // Au-delà de child_age_max : traité comme un adulte,
            // aucun supplément enfant à calculer ici.
            return '0.0000';
        }

        return bcmul(
            $adultNightlyRate,
            bcdiv((string) $this->child_rate_percent, '100', 6),
            4,
        );
    }
}
