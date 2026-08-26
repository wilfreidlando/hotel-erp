<?php

declare(strict_types=1);

namespace App\Domain\Pos\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * POS — Multivente Sale aggregate.
 *
 * State machine:
 *   open                       → in-progress (lines being added/sent)
 *   open | paid                → transferred_to_folio (room-charge flow)
 *   open                       → cancelled (manager void)
 *   open                       → paid (cash/card/online settled)
 *
 * Balance invariant: total - paid_amount - discount_amount = balance.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $number
 * @property string|null $table_id
 * @property string|null $folio_id
 * @property string|null $reservation_id
 * @property string|null $guest_id
 * @property string|null $guest_name
 * @property int $covers
 * @property string $channel
 * @property string $status
 * @property string $server_user_id
 * @property string $subtotal
 * @property string $tax_total
 * @property string $total
 * @property string $paid_amount
 * @property string $discount_amount
 * @property string $gratuity_amount
 * @property string $tip_amount
 * @property string $balance
 * @property string $currency
 * @property \Illuminate\Support\Carbon $opened_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 */
class PosSale extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_OPEN = 'open';
    public const STATUS_TRANSFERRED_TO_FOLIO = 'transferred_to_folio';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_PAID = 'paid';

    public const CHANNEL_DIRECT = 'DIRECT';
    public const CHANNEL_ROOM_CHARGE = 'ROOM_CHARGE';
    /**
     * Walk-in customer — external guest who comes to the restaurant/bar
     * without being a hotel resident. Same settlement flow as DIRECT
     * (cash/card) but tracked separately for analytics:
     *   - revenue_split by channel (resident vs walk-in)
     *   - average ticket by channel
     *   - staff incentives split
     * Distinct from DIRECT, which covers hotel residents paying
     * immediately without charging to their folio.
     */
    public const CHANNEL_WALK_IN = 'WALK_IN';

    protected $table = 'pos_sales';

    protected $fillable = [
        'id', 'establishment_id', 'number', 'reference', 'table_id', 'folio_id', 'reservation_id',
        'guest_id', 'guest_name', 'covers', 'channel', 'status',
        'server_user_id', 'subtotal', 'tax_total', 'total',
        'paid_amount', 'discount_amount', 'gratuity_amount', 'tip_amount',
        'balance', 'rounding_adjustment_cents', 'currency', 'opened_at', 'closed_at', 'notes',
        'idempotency_key', 'settle_idempotency_key',
    ];

    protected $casts = [
        'covers' => 'integer',
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'gratuity_amount' => 'decimal:2',
        'tip_amount' => 'decimal:2',
        'balance' => 'decimal:2',
        'rounding_adjustment_cents' => 'integer',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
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

    public function table(): BelongsTo
    {
        return $this->belongsTo(PosTable::class, 'table_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PosSaleLine::class, 'sale_id')->orderBy('sort_order');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(PosSaleAdjustment::class, 'sale_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isSettled(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_TRANSFERRED_TO_FOLIO], true);
    }

    /** Recompute totals from lines + adjustments — single source of truth. */
    public function recomputeTotals(): void
    {
        $subtotal = (float) $this->lines()->sum('amount');
        $tax = (float) $this->lines()->sum('tax_amount');
        $discount = (float) $this->adjustments()
            ->where('kind', 'DISCOUNT')
            ->sum('amount');
        $gratuity = (float) $this->adjustments()
            ->where('kind', 'GRATUITY')
            ->sum('amount');
        $tip = (float) $this->adjustments()
            ->where('kind', 'TIP')
            ->sum('amount');

        $total = max(0, $subtotal + $tax + $gratuity - $discount);
        $balance = max(0, $total - (float) $this->paid_amount);

        $this->update([
            'subtotal' => $subtotal,
            'tax_total' => $tax,
            'discount_amount' => $discount,
            'gratuity_amount' => $gratuity,
            'tip_amount' => $tip,
            'total' => $total,
            'balance' => $balance,
        ]);
    }
}
