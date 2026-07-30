<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use App\Domain\Inventory\Models\StockLevel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property StockLevel $resource
 */
final class StockLevelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'stock_item_id' => $this->resource->stock_item_id,
            'warehouse_id' => $this->resource->warehouse_id,
            'quantity_on_hand' => (string) $this->resource->quantity_on_hand,
            'quantity_reserved' => (string) $this->resource->quantity_reserved,
            'quantity_available' => (string) $this->resource->quantity_available,
            'average_cost' => (string) $this->resource->average_cost,
            'last_movement_at' => $this->resource->last_movement_at?->toIso8601String(),
            'last_counted_at' => $this->resource->last_counted_at?->toIso8601String(),
        ];
    }
}
