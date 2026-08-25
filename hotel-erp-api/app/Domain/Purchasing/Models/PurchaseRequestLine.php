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
 * Purchasing — One line of a purchase request.
 *
 * @property string $id
 * @property string $request_id
 * @property string|null $stock_item_id
 * @property string $description
 * @property string $quantity
 * @property string $unit
 * @property string $estimated_unit_cost
 * @property string $estimated_total
 * @property string|null $preferred_supplier_id
 * @property string|null $notes
 */
class PurchaseRequestLine extends Model
{
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'purchase_request_lines';

    protected $fillable = [
        'establishment_id', 'request_id', 'stock_item_id', 'description', 'quantity', 'unit',
        'estimated_unit_cost', 'estimated_total', 'preferred_supplier_id', 'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'estimated_unit_cost' => 'decimal:4',
        'estimated_total' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class, 'request_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
}
