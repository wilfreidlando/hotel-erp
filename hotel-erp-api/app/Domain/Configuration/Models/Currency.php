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
 * @property string $code
 * @property string $name
 * @property string $symbol
 * @property int $decimal_places
 * @property string|null $rounding_increment
 * @property string $decimal_separator
 * @property string $thousands_separator
 * @property string $symbol_position
 * @property string|null $exchange_rate_to_base
 * @property string|null $base_currency
 * @property bool $is_base
 * @property string $status
 * @property array<string, mixed>|null $settings
 */
class Currency extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'currencies';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'symbol',
        'decimal_places',
        'rounding_increment',
        'decimal_separator',
        'thousands_separator',
        'symbol_position',
        'exchange_rate_to_base',
        'base_currency',
        'is_base',
        'status',
        'settings',
    ];

    protected $casts = [
        'decimal_places' => 'integer',
        'rounding_increment' => 'decimal:4',
        'exchange_rate_to_base' => 'decimal:6',
        'is_base' => 'boolean',
        'settings' => 'array',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const POSITION_BEFORE = 'before';
    public const POSITION_AFTER = 'after';

    /**
     * Chantier 3 — M6-8bis/D-027 : « le nombre de décimales est une
     * propriété de la devise, jamais une constante du système ».
     * Repli utilisé quand aucune ligne `currencies` n'existe pour
     * l'établissement (le modèle n'est aujourd'hui pas toujours
     * peuplé — beaucoup de code ne connaît la devise que par son
     * code ISO sur `establishments.currency`) : normes ISO 4217 pour
     * les devises sans sous-unité couramment rencontrées sur le
     * marché cible, 2 décimales sinon. Une ligne `currencies` en
     * base reste toujours prioritaire (P9 — la personnalisation est
     * de la donnée).
     *
     * @var array<string, int>
     */
    private const array DEFAULT_DECIMAL_PLACES = [
        'XAF' => 0, // Franc CFA (Afrique centrale) — D-027
        'XOF' => 0, // Franc CFA (Afrique de l'Ouest), même famille
        'JPY' => 0,
        'KRW' => 0,
    ];

    /**
     * Repli d'incrément d'arrondi du total à payer (D-032). `null` =
     * pas d'incrément spécial, arrondi normal à la plus petite unité
     * de la devise.
     *
     * @var array<string, float>
     */
    private const array DEFAULT_ROUNDING_INCREMENT = [
        'XAF' => 25.0,
        'XOF' => 25.0,
    ];

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    public function format(float|int|string $amount): string
    {
        $formatted = number_format(
            (float) $amount,
            $this->decimal_places,
            $this->decimal_separator,
            $this->thousands_separator,
        );

        return $this->symbol_position === self::POSITION_BEFORE
            ? $this->symbol . $formatted
            : $formatted . $this->symbol;
    }

    /**
     * Résout la devise pour un établissement — la ligne `currencies`
     * en base si elle existe (et fait autorité), sinon une instance
     * transitoire (jamais persistée) portant les valeurs par défaut
     * du code ISO. Ne renvoie jamais null : le code appelant a
     * toujours une règle de décimales/arrondi à appliquer.
     */
    public static function resolveFor(string $establishmentId, string $code): self
    {
        $existing = static::query()
            ->where('establishment_id', $establishmentId)
            ->where('code', $code)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $currency = new self();
        $currency->establishment_id = $establishmentId;
        $currency->code = $code;
        $currency->decimal_places = self::DEFAULT_DECIMAL_PLACES[$code] ?? 2;
        $currency->rounding_increment = self::DEFAULT_ROUNDING_INCREMENT[$code] ?? null;
        $currency->decimal_separator = ',';
        $currency->thousands_separator = ' ';
        $currency->symbol_position = self::POSITION_AFTER;
        $currency->symbol = $code;

        return $currency;
    }

    /**
     * L'incrément d'arrondi effectif : `rounding_increment` s'il est
     * posé, sinon la plus petite unité représentable par
     * `decimal_places` (M8-19/M30-15 — jamais un arrondi arbitraire
     * non déclaré).
     */
    public function effectiveRoundingIncrement(): float
    {
        if ($this->rounding_increment !== null && (float) $this->rounding_increment > 0) {
            return (float) $this->rounding_increment;
        }

        return 10 ** (-$this->decimal_places);
    }

    /**
     * Chantier 3 — M30-14/M30-15/D-032 : arrondit un total **déjà
     * calculé exactement** (jamais un arrondi intermédiaire — c'est
     * la responsabilité de l'appelant) au multiple de
     * `effectiveRoundingIncrement()` le plus proche, et renvoie
     * l'écart comme ligne d'arrondi explicite séparée.
     *
     * @return array{rounded: float, adjustment: float}
     */
    public function roundTotal(float $exactTotal): array
    {
        $increment = $this->effectiveRoundingIncrement();
        $rounded = round($exactTotal / $increment) * $increment;
        $rounded = round($rounded, max(0, $this->decimal_places));

        return [
            'rounded' => $rounded,
            'adjustment' => round($rounded - $exactTotal, 4),
        ];
    }

    /**
     * M8-18 — un prix saisi par un humain (tarif, supplément) est un
     * multiple de `effectiveRoundingIncrement()` quand la devise en
     * porte un — contrôlé à la saisie, pas seulement au total.
     */
    public function isValidHumanEnteredAmount(float $amount): bool
    {
        $increment = $this->effectiveRoundingIncrement();
        if ($increment <= (10 ** (-$this->decimal_places))) {
            // Pas d'incrément spécial pour cette devise (ex. EUR) —
            // toute valeur représentable dans ses décimales est valide.
            return true;
        }

        $remainder = fmod($amount, $increment);

        return abs($remainder) < 0.0001 || abs($remainder - $increment) < 0.0001;
    }
}
