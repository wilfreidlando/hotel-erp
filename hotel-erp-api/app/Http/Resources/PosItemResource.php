<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Pos\Models\PosItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property PosItem $resource
 */
final class PosItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'sku' => $this->resource->sku,
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'kind' => $this->resource->kind,
            'station' => $this->resource->station,
            'price' => (string) $this->resource->price,
            'tax_rate' => (string) $this->resource->tax_rate,
            'tax_id' => $this->resource->tax_id,
            'allergens' => $this->resource->allergens,
            'is_active' => (bool) $this->resource->is_active,
            'available_from' => $this->resource->available_from,
            'available_until' => $this->resource->available_until,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
