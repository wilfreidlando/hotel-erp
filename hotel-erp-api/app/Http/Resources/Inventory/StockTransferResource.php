<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\StockTransferLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property StockTransfer $resource
 */
final class StockTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'reference' => $this->resource->reference,
            'status' => $this->resource->status->value,
            'source_warehouse_id' => $this->resource->source_warehouse_id,
            'target_warehouse_id' => $this->resource->target_warehouse_id,
            'requested_by' => $this->resource->requested_by,
            'requested_at' => $this->resource->requested_at?->toIso8601String(),
            'completed_by' => $this->resource->completed_by,
            'completed_at' => $this->resource->completed_at?->toIso8601String(),
            'reason' => $this->resource->reason,
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn (StockTransferLine $l) => [
                    'id' => $l->id,
                    'stock_item_id' => $l->stock_item_id,
                    'quantity' => (string) $l->quantity,
                    'unit_cost' => (string) $l->unit_cost,
                    'lot_reference' => $l->lot_reference,
                ])->all()
                : [],
        ];
    }
}
