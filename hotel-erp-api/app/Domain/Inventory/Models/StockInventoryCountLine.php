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

/**
 * Inventory — One counted line in an inventory count session.
 *
 * Variance = counted - theoretical. On validation, the variance
 * drives an INVENTORY_ADJUSTMENT movement.
 *
 * HOTFIX-CHECKLIST Sprint HF1 T7:
 *   Added `establishment_id` to fillable + BelongsToTenant trait.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $count_id
 * @property string $stock_item_id
 * @property string $theoretical_qty
 * @property string $counted_qty
 * @property string $variance_qty
 * @property string $unit_cost
 * @property string $variance_cost
 * @property string|null $justification
 * @property string|null $lot_reference
 */
class StockInventoryCountLine extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'stock_inventory_count_lines';

    protected $fillable = [
        'id', 'establishment_id', 'count_id', 'stock_item_id',
        'theoretical_qty', 'counted_qty',
        'variance_qty', 'unit_cost', 'variance_cost', 'justification',
        'lot_reference',
    ];

    protected $casts = [
        'theoretical_qty' => 'decimal:3',
        'counted_qty' => 'decimal:3',
        'variance_qty' => 'decimal:3',
        'unit_cost' => 'decimal:4',
        'variance_cost' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function count(): BelongsTo
    {
        return $this->belongsTo(StockInventoryCount::class, 'count_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
}