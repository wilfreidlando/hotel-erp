<?php

declare(strict_types=1);

namespace App\Http\Resources\RoomCategory;

use App\Domain\RoomCategory\Models\RoomCategory;
use App\Http\Resources\ApiResource;

/**
 * @mixin RoomCategory
 */
final class RoomCategoryResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var RoomCategory $this */
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'commercial_description' => $this->commercial_description,
            'standard_capacity' => $this->standard_capacity,
            'base_rate' => (float) $this->base_rate,
            'photos' => $this->photos,
            'status' => $this->status,
            'is_active' => $this->isActive(),
            'equipment' => EquipmentResource::collection($this->whenLoaded('equipment')),
            'photos_gallery' => RoomCategoryPhotoResource::collection($this->whenLoaded('photos')),
            'equipment_count' => $this->when(isset($this->equipment_count), $this->equipment_count),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
