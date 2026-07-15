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
        'exchange_rate_to_base' => 'decimal:6',
        'is_base' => 'boolean',
        'settings' => 'array',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const POSITION_BEFORE = 'before';
    public const POSITION_AFTER = 'after';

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
}
