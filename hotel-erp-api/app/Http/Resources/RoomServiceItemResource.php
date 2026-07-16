<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Services\Models\RoomServiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property RoomServiceItem $resource
 */
final class RoomServiceItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'section' => $this->resource->section,
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'image_url' => $this->resource->image_url,
            'price' => (string) $this->resource->price,
            'tax_rate' => (string) $this->resource->tax_rate,
            'tax_id' => $this->resource->tax_id,
            'allergens' => $this->resource->allergens,
            'available_from' => $this->resource->available_from,
            'available_until' => $this->resource->available_until,
            'prep_minutes' => (int) $this->resource->prep_minutes,
            'is_active' => (bool) $this->resource->is_active,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
