<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $establishment_id
 * @property string $name
 * @property string $code
 * @property string $type
 * @property string $rate
 * @property string|null $min_amount
 * @property string|null $max_amount
 * @property string $applies_to
 * @property bool $is_inclusive
 * @property string $status
 * @property \Carbon\Carbon|null $effective_from
 * @property \Carbon\Carbon|null $effective_until
 * @property array<string, mixed>|null $settings
 */
class Tax extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'taxes';

    protected $fillable = [
        'establishment_id',
        'name',
        'code',
        'type',
        'rate',
        'min_amount',
        'max_amount',
        'applies_to',
        'is_inclusive',
        'status',
        'effective_from',
        'effective_until',
        'settings',
    ];

    protected $casts = [
        'rate' => 'decimal:4',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'is_inclusive' => 'boolean',
        'effective_from' => 'date',
        'effective_until' => 'date',
        'settings' => 'array',
    ];

    public const TYPE_VAT = 'vat';
    public const TYPE_TOURIST_TAX = 'tourist_tax';
    public const TYPE_SERVICE_CHARGE = 'service_charge';
    public const TYPE_LOCAL = 'local';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isEffectiveOn(\DateTimeInterface $date): bool
    {
        if ($this->effective_from && $date < $this->effective_from) {
            return false;
        }
        if ($this->effective_until && $date > $this->effective_until) {
            return false;
        }

        return true;
    }

    /**
     * Chantier 4 — M30-13/M30-É3 : la taxe de séjour se calcule
     * « selon les règles locales — âge, statut de résidence ». Ces
     * règles varient d'un établissement à l'autre et d'un pays à
     * l'autre — jamais codées en dur (AGENTS.md), toujours lues
     * depuis `settings` (P9 — la personnalisation est de la donnée).
     * Sans configuration, aucune exonération ne s'applique — le
     * comportement actuel (taxe due dans tous les cas) reste le
     * repli par défaut.
     */
    public function exemptionMinAge(): ?int
    {
        $value = $this->settings['exemption_min_age'] ?? null;

        return $value !== null ? (int) $value : null;
    }

    /**
     * Codes pays (ISO 3166-1 alpha-3, alignés sur `Guest::nationality`)
     * considérés résidents et donc exonérés — établis par
     * l'établissement, jamais par le code.
     *
     * @return list<string>
     */
    public function exemptNationalities(): array
    {
        $value = $this->settings['exempt_nationalities'] ?? [];

        return is_array($value) ? array_map('strtoupper', $value) : [];
    }

    /**
     * Un client est-il exonéré de cette taxe, selon son âge à la
     * date du séjour et sa nationalité ? Ni l'un ni l'autre configuré
     * → jamais exonéré (comportement actuel préservé par défaut).
     */
    public function isGuestExempt(?\App\Domain\Guest\Models\Guest $guest, \DateTimeInterface $onDate): bool
    {
        if ($guest === null) {
            return false;
        }

        $minAge = $this->exemptionMinAge();
        if ($minAge !== null && $guest->birth_date !== null) {
            $age = $guest->birth_date->diffInYears($onDate);
            if ($age < $minAge) {
                return true;
            }
        }

        $exemptNationalities = $this->exemptNationalities();
        if ($exemptNationalities !== [] && $guest->nationality !== null) {
            if (in_array(strtoupper($guest->nationality), $exemptNationalities, true)) {
                return true;
            }
        }

        return false;
    }
}
