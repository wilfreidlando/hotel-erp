<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Guarantee policy.
 *
 * Vol.1 §Module 6:
 *   "Politique de garantie : dépôt requis (montant ou pourcentage)
 *    ou empreinte bancaire, délai de prise de garantie après
 *    réservation."
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string $guarantee_type                       none | deposit_percent | deposit_fixed | card_imprint
 * @property string $amount_value                        % or fixed amount
 * @property int    $take_guarantee_after_hours           after booking confirmation
 * @property \Illuminate\Support\Carbon|null $effective_from
 * @property \Illuminate\Support\Carbon|null $effective_until
 * @property bool   $is_active
 */
class GuaranteePolicy extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'guarantee_policies';

    public const TYPE_NONE = 'none';
    public const TYPE_DEPOSIT_PERCENT = 'deposit_percent';
    public const TYPE_DEPOSIT_FIXED = 'deposit_fixed';
    public const TYPE_CARD_IMPRINT = 'card_imprint';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'guarantee_type',
        'amount_value',
        'take_guarantee_after_hours',
        'effective_from',
        'effective_until',
        'is_active',
    ];

    protected $casts = [
        'amount_value' => 'decimal:2',
        'take_guarantee_after_hours' => 'integer',
        'effective_from' => 'date',
        'effective_until' => 'date',
        'is_active' => 'boolean',
    ];

    public function requiresCardImprint(): bool
    {
        return $this->guarantee_type === self::TYPE_CARD_IMPRINT;
    }

    /**
     * D-102a — Teste si la garantie est effective à une date donnée.
     * Cohérent avec `Tax::isEffectiveOn()` et `RatePeriod::isActiveOn()`.
     * Période nulle (from + until = null) = permanente, comportement
     * par défaut inchangé.
     */
    public function isEffectiveOn(\DateTimeInterface|string|null $when): bool
    {
        if ($when === null) {
            return true;
        }
        $when = \Illuminate\Support\Carbon::parse($when)->startOfDay();
        if ($this->effective_from !== null && $when->lt(\Illuminate\Support\Carbon::parse($this->effective_from)->startOfDay())) {
            return false;
        }
        if ($this->effective_until !== null && $when->gt(\Illuminate\Support\Carbon::parse($this->effective_until)->startOfDay())) {
            return false;
        }
        return true;
    }
}
