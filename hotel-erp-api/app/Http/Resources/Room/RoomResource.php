<?php

declare(strict_types=1);

namespace App\Http\Resources\Room;

use App\Domain\Room\Models\Room;
use App\Http\Resources\ApiResource;
use App\Http\Resources\RoomCategory\RoomCategoryResource;

/**
 * @mixin Room
 */
final class RoomResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Room $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'room_category_id' => $this->room_category_id,
            'number' => $this->number,
            'floor' => $this->floor,
            'building' => $this->building,
            'wing' => $this->wing,
            'area_sqm' => $this->area_sqm,
            'max_occupancy' => $this->max_occupancy,
            'bed_type' => $this->bed_type?->value,
            'bed_type_label' => $this->bed_type?->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_color' => $this->status->color(),
            'is_available' => $this->isAvailable(),
            'is_occupied' => $this->isOccupied(),
            'is_blocked' => $this->isBlocked(),
            'blocked_reason' => $this->blocked_reason,
            'blocked_until' => $this->blocked_until?->toIso8601String(),
            'notes' => $this->notes,
            'created_offline' => $this->created_offline,
            'terminal_id' => $this->terminal_id,
            'synced_at' => $this->synced_at?->toIso8601String(),
            'lamport_seq' => $this->lamport_seq,
            'category' => new RoomCategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
