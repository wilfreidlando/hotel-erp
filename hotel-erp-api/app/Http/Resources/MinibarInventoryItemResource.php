<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Services\Models\MinibarInventoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property MinibarInventoryItem $resource
 */
final class MinibarInventoryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'room_category_id' => $this->resource->room_category_id,
            'sku' => $this->resource->sku,
            'product_name' => $this->resource->product_name,
            'unit_price' => (string) $this->resource->unit_price,
            'tax_id' => $this->resource->tax_id,
            'expected_quantity' => (int) $this->resource->expected_quantity,
            'image_url' => $this->resource->image_url,
            'is_active' => (bool) $this->resource->is_active,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
