<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Models;

use App\Domain\Inventory\Models\StockItem;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Purchasing — One line of a purchase order.
 *
 * @property string $id
 * @property string $po_id
 * @property string|null $stock_item_id
 * @property string $description
 * @property string $quantity_ordered
 * @property string $quantity_received
 * @property string $unit
 * @property string $unit_cost
 * @property string $tax_rate
 * @property string|null $tax_id
 * @property string $line_total
 * @property string|null $notes
 */
class PurchaseOrderLine extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'purchase_order_lines';

    protected $fillable = [
        'po_id', 'stock_item_id', 'description', 'quantity_ordered',
        'quantity_received', 'unit', 'unit_cost', 'tax_rate', 'tax_id',
        'line_total', 'notes',
    ];

    protected $casts = [
        'quantity_ordered' => 'decimal:3',
        'quantity_received' => 'decimal:3',
        'unit_cost' => 'decimal:4',
        'tax_rate' => 'decimal:4',
        'line_total' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function quantityRemaining(): float
    {
        return max(0, (float) $this->quantity_ordered - (float) $this->quantity_received);
    }

    public function isFullyReceived(): bool
    {
        return $this->quantityRemaining() <= 0.0005;
    }
}
