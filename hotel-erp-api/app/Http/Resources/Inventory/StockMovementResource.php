<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use App\Domain\Inventory\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property StockMovement $resource
 */
final class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'stock_item_id' => $this->resource->stock_item_id,
            'warehouse_id' => $this->resource->warehouse_id,
            'type' => $this->resource->type->value,
            'quantity' => (string) $this->resource->quantity,
            'unit_cost' => (string) $this->resource->unit_cost,
            'total_cost' => (string) $this->resource->total_cost,
            'source_type' => $this->resource->source_type,
            'source_id' => $this->resource->source_id,
            'reason' => $this->resource->reason,
            'stock_operation_id' => $this->resource->stock_operation_id,
            'actor_user_id' => $this->resource->actor_user_id,
            'terminal_id' => $this->resource->terminal_id,
            'occurred_at' => $this->resource->occurred_at?->toIso8601String(),
            'created_offline' => (bool) $this->resource->created_offline,
            'lamport_seq' => (int) $this->resource->lamport_seq,
            'synced_at' => $this->resource->synced_at?->toIso8601String(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
