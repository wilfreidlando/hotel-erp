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
}
