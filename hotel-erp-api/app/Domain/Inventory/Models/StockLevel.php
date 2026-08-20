<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Inventory — Stock level for a (item, warehouse) pair.
 *
 * ADR-0027 §2: levels are denormalized for fast reading. The single
 * source of truth is the SUM of stock_movements; this row is updated
 * transactionally with each movement.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $stock_item_id
 * @property string $warehouse_id
 * @property string $quantity_on_hand
 * @property string $quantity_reserved
 * @property string $average_cost
 * @property \Illuminate\Support\Carbon|null $last_movement_at
 * @property \Illuminate\Support\Carbon|null $last_counted_at
 */
class StockLevel extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'stock_levels';

    protected $fillable = [
        'id', 'establishment_id', 'stock_item_id', 'warehouse_id',
        'quantity_on_hand', 'quantity_reserved', 'average_cost',
        'last_movement_at', 'last_counted_at',
    ];

    protected $casts = [
        'quantity_on_hand' => 'decimal:3',
        'quantity_reserved' => 'decimal:3',
        'average_cost' => 'decimal:4',
        'last_movement_at' => 'datetime',
        'last_counted_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(StockWarehouse::class, 'warehouse_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'stock_item_id', 'stock_item_id')
            ->where('warehouse_id', $this->warehouse_id);
    }

    /** Computed available qty (on_hand - reserved). Never negative. */
    public function getQuantityAvailableAttribute(): float
    {
        return max(0, (float) $this->quantity_on_hand - (float) $this->quantity_reserved);
    }
}
