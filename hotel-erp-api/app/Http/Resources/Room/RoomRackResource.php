<?php

declare(strict_types=1);

namespace App\Http\Resources\Room;

use App\Domain\Room\Models\Room;
use App\Http\Resources\ApiResource;
use Illuminate\Http\Request;

/**
 * Lightweight resource for the Room Rack — front desk status board.
 * Returns only the fields needed for the visual grid.
 *
 * @mixin Room
 */
final class RoomRackResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        /** @var Room $this */
        return [
            'id' => $this->id,
            'number' => $this->number,
            'floor' => $this->floor,
            'building' => $this->building,
            'wing' => $this->wing,
            'bed_type' => $this->bed_type?->value,
            'max_occupancy' => $this->max_occupancy,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'status_color' => $this->status->color(),
            'is_available' => $this->isAvailable(),
            'is_occupied' => $this->isOccupied(),
            'is_blocked' => $this->isBlocked(),
            'blocked_reason' => $this->blocked_reason,
            'blocked_until' => $this->blocked_until?->toIso8601String(),
            'category_name' => $this->category?->name,
            'room_category_id' => $this->room_category_id,
            'lamport_seq' => $this->lamport_seq,
            'synced_at' => $this->synced_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
