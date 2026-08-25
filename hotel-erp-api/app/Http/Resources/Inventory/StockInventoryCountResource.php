<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Inventory\Models\StockInventoryCountLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property StockInventoryCount $resource
 */
final class StockInventoryCountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'warehouse_id' => $this->resource->warehouse_id,
            'reference' => $this->resource->reference,
            'status' => $this->resource->status->value,
            'started_by' => $this->resource->started_by,
            'started_at' => $this->resource->started_at?->toIso8601String(),
            'validated_by' => $this->resource->validated_by,
            'validated_at' => $this->resource->validated_at?->toIso8601String(),
            'cancelled_by' => $this->resource->cancelled_by,
            'cancelled_at' => $this->resource->cancelled_at?->toIso8601String(),
            'total_variance_cost' => (string) $this->resource->total_variance_cost,
            'notes' => $this->resource->notes,
            // Audit M34 Lot C — expose `lines_count` even when lines
            // are not eager-loaded, so list pages can show the number
            // of counted items.
            'lines_count' => (int) (
                $this->resource->lines_count
                ?? ($this->resource->relationLoaded('lines') ? $this->resource->lines->count() : null)
            ),
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn (StockInventoryCountLine $l) => [
                    'id' => $l->id,
                    'stock_item_id' => $l->stock_item_id,
                    'theoretical_qty' => (string) $l->theoretical_qty,
                    'counted_qty' => (string) $l->counted_qty,
                    'variance_qty' => (string) $l->variance_qty,
                    'unit_cost' => (string) $l->unit_cost,
                    'variance_cost' => (string) $l->variance_cost,
                    'justification' => $l->justification,
                    'lot_reference' => $l->lot_reference,
                ])->all()
                : [],
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}