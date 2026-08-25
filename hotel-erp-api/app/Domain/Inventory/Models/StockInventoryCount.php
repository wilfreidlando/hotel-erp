<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Domain\Inventory\Enums\InventoryCountStatus;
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
 * Inventory — Periodic inventory count session.
 *
 * Lifecycle: DRAFT → IN_PROGRESS → AWAITING_VALIDATION → VALIDATED.
 * On VALIDATED, the variances are written as INVENTORY_ADJUSTMENT
 * movements and stock_levels are reconciled.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $warehouse_id
 * @property string $reference
 * @property InventoryCountStatus $status
 * @property string|null $started_by
 * @property \Illuminate\Support\Carbon $started_at
 * @property string|null $validated_by
 * @property \Illuminate\Support\Carbon|null $validated_at
 * @property string|null $cancelled_by
 * @property \Illuminate\Support\Carbon|null $cancelled_at
 * @property string $total_variance_cost
 * @property string|null $notes
 */
class StockInventoryCount extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'stock_inventory_counts';

    protected $fillable = [
        'id', 'establishment_id', 'warehouse_id', 'reference', 'status',
        'started_by', 'started_at', 'validated_by', 'validated_at',
        'cancelled_by', 'cancelled_at', 'total_variance_cost', 'notes',
    ];

    protected $casts = [
        'status' => InventoryCountStatus::class,
        'started_at' => 'datetime',
        'validated_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'total_variance_cost' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(StockWarehouse::class, 'warehouse_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockInventoryCountLine::class, 'count_id');
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    public function transitionTo(InventoryCountStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new \App\Domain\Inventory\Exceptions\InventoryCountImmutabilityException(
                $this->status->value,
                "transition to {$next->value}",
            );
        }
        $this->status = $next;
        $this->save();
    }
}
