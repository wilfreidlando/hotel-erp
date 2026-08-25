<?php

declare(strict_types=1);

namespace App\Domain\Rate\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 8 — Promo code (marketing campaign discount).
 *
 * Two discount kinds:
 *   PERCENT      : e.g. -15 % applied to the eligible subtotal
 *   FIXED_AMOUNT : e.g. -50 € flat
 *
 * Constraints:
 *   - Valid within [valid_from, valid_until]
 *   - Optional min_nights / min_total floor
 *   - Optional max_uses_per_booking / max_total_uses ceiling
 *   - Optional scoping to specific room categories or rate plans
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string|null $description
 * @property string $discount_kind
 * @property string $discount_value
 * @property string $currency
 * @property int $min_nights
 * @property string|null $min_total
 * @property \Illuminate\Support\Carbon $valid_from
 * @property \Illuminate\Support\Carbon $valid_until
 * @property int|null $max_uses_per_booking
 * @property int|null $max_total_uses
 * @property int $current_uses
 * @property array<int,string>|null $room_category_ids
 * @property array<int,string>|null $rate_plan_ids
 * @property bool $is_active
 */
class PromoCode extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const KIND_PERCENT = 'PERCENT';
    public const KIND_FIXED_AMOUNT = 'FIXED_AMOUNT';

    protected $table = 'promo_codes';

    protected $fillable = [
        'establishment_id', 'code', 'description',
        'discount_kind', 'discount_value', 'currency',
        'min_nights', 'min_total', 'valid_from', 'valid_until',
        'max_uses_per_booking', 'max_total_uses', 'current_uses',
        'room_category_ids', 'rate_plan_ids', 'is_active',
    ];

    protected $casts = [
        // Chantier 28 — M8-É7 : voir la note dans RatePlan::$casts.
        'discount_value' => 'decimal:4',
        'min_nights' => 'integer',
        'min_total' => 'decimal:4',
        'max_uses_per_booking' => 'integer',
        'max_total_uses' => 'integer',
        'current_uses' => 'integer',
        'room_category_ids' => 'array',
        'rate_plan_ids' => 'array',
        'is_active' => 'boolean',
        'valid_from' => 'date',
        'valid_until' => 'date',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function isValidOn(\DateTimeInterface $when): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $today = $when->format('Y-m-d');
        return $today >= $this->valid_from->format('Y-m-d')
            && $today <= $this->valid_until->format('Y-m-d');
    }

    public function hasQuotaLeft(): bool
    {
        return $this->max_total_uses === null || $this->current_uses < $this->max_total_uses;
    }
}
