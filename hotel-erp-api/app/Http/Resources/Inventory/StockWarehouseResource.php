<?php

declare(strict_types=1);

namespace App\Http\Resources\Inventory;

use App\Domain\Inventory\Models\StockWarehouse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property StockWarehouse $resource
 */
final class StockWarehouseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'code' => $this->resource->code,
            'name' => $this->resource->name,
            'kind' => $this->resource->kind->value,
            'address' => $this->resource->address,
            'is_active' => (bool) $this->resource->is_active,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
