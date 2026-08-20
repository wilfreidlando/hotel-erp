<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Domain\Inventory\Enums\StockMovementType;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Inventory — Single stock movement (append-only journal).
 *
 * ADR-0027 §5: each movement is idempotent on `stock_operation_id`.
 * The polarity of `quantity` is the canonical sign (positive = IN,
 * negative = OUT, depends on type).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $stock_item_id
 * @property string $warehouse_id
 * @property StockMovementType $type
 * @property string $quantity — signed (positive = IN, negative = OUT)
 * @property string $unit_cost
 * @property string $total_cost
 * @property string|null $source_type
 * @property string|null $source_id
 * @property string|null $reason
 * @property string $stock_operation_id — idempotency key, UNIQUE
 * @property string|null $actor_user_id
 * @property string|null $terminal_id
 * @property \Illuminate\Support\Carbon $occurred_at
 * @property bool $created_offline
 * @property int $lamport_seq
 * @property \Illuminate\Support\Carbon|null $synced_at
 * @property string|null $reversed_by_movement_id
 */
class StockMovement extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'stock_movements';

    protected $fillable = [
        'id', 'establishment_id', 'stock_item_id', 'warehouse_id', 'type',
        'quantity', 'unit_cost', 'total_cost', 'source_type', 'source_id',
        'reason', 'stock_operation_id', 'actor_user_id', 'terminal_id',
        'occurred_at', 'created_offline', 'lamport_seq', 'synced_at',
        'reversed_by_movement_id',
    ];

    protected $casts = [
        'type' => StockMovementType::class,
        'quantity' => 'decimal:3',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:2',
        'occurred_at' => 'datetime',
        'created_offline' => 'boolean',
        'lamport_seq' => 'integer',
        'synced_at' => 'datetime',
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

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function lotMovements(): HasMany
    {
        return $this->hasMany(StockLotMovement::class, 'movement_id');
    }

    public function isInbound(): bool
    {
        return (float) $this->quantity > 0;
    }

    public function isOutbound(): bool
    {
        return (float) $this->quantity < 0;
    }
}
