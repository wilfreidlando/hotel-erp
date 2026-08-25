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
 * Inventory — One line of a stock transfer.
 *
 * HOTFIX-CHECKLIST Sprint HF1 T7:
 *   Added `establishment_id` to fillable + BelongsToTenant trait. The
 *   column already existed in the migration (denormalised from
 *   stock_transfers), but the model did not expose it, causing
 *   `NOT NULL establishment_id` violations on insert.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $transfer_id
 * @property string $stock_item_id
 * @property string $quantity
 * @property string $unit_cost
 * @property string|null $lot_reference
 */
class StockTransferLine extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'stock_transfer_lines';

    protected $fillable = [
        'id', 'establishment_id', 'transfer_id', 'stock_item_id',
        'quantity', 'unit_cost', 'lot_reference',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_cost' => 'decimal:4',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class, 'transfer_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
}