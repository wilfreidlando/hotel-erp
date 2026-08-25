<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Domain\Inventory\Enums\StockTransferStatus;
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
 * Inventory — Inter-warehouse stock transfer.
 *
 * ADR-0027 §3 + §7: a transfer creates TWO movements atomically:
 *   TRANSFER_OUT on source_warehouse_id
 *   TRANSFER_IN on target_warehouse_id
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $source_warehouse_id
 * @property string $target_warehouse_id
 * @property string $reference
 * @property StockTransferStatus $status
 * @property string|null $requested_by
 * @property \Illuminate\Support\Carbon $requested_at
 * @property string|null $completed_by
 * @property \Illuminate\Support\Carbon|null $completed_at
 * @property string|null $reason
 */
class StockTransfer extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'stock_transfers';

    protected $fillable = [
        'id', 'establishment_id', 'source_warehouse_id', 'target_warehouse_id',
        'reference', 'status', 'requested_by', 'requested_at',
        'completed_by', 'completed_at', 'reason',
    ];

    protected $casts = [
        'status' => StockTransferStatus::class,
        'requested_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(StockWarehouse::class, 'source_warehouse_id');
    }

    public function targetWarehouse(): BelongsTo
    {
        return $this->belongsTo(StockWarehouse::class, 'target_warehouse_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockTransferLine::class, 'transfer_id');
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }
}
