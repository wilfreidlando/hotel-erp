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
 * Inventory — Lot tracking line (optional).
 *
 * Active only when stock_item.track_lots = true. Carries expiry
 * date + lot reference for HACCP traceability (food / beverage).
 *
 * HOTFIX-CHECKLIST Sprint HF1 T7:
 *   Added `establishment_id` to fillable + BelongsToTenant trait.
 */
class StockLotMovement extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'stock_lot_movements';

    protected $fillable = [
        'id', 'establishment_id', 'movement_id', 'stock_item_id',
        'lot_reference', 'quantity', 'expiry_date',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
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

    public function movement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'movement_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
}