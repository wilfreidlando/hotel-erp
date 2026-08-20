<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Models;

use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Purchasing — One line of a goods receipt.
 *
 * @property string $id
 * @property string $receipt_id
 * @property string $po_line_id
 * @property string|null $stock_item_id
 * @property string $warehouse_id
 * @property string $quantity_received
 * @property string $unit_cost
 * @property string $line_total
 * @property bool $accepted
 * @property string $refused_qty
 * @property string|null $refusal_reason
 * @property string|null $lot_reference
 * @property Carbon|null $expiry_date
 */
class GoodsReceiptLine extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'goods_receipt_lines';

    protected $fillable = [
        'receipt_id', 'po_line_id', 'stock_item_id', 'warehouse_id',
        'quantity_received', 'unit_cost', 'line_total', 'accepted',
        'refused_qty', 'refusal_reason', 'lot_reference', 'expiry_date',
    ];

    protected $casts = [
        'quantity_received' => 'decimal:3',
        'unit_cost' => 'decimal:4',
        'line_total' => 'decimal:2',
        'accepted' => 'boolean',
        'refused_qty' => 'decimal:3',
        'expiry_date' => 'date',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'receipt_id');
    }

    public function purchaseOrderLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class, 'po_line_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(StockWarehouse::class, 'warehouse_id');
    }
}
