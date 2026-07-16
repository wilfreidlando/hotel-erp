<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Services\Models\ConferenceRoom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ConferenceRoom $resource
 */
final class ConferenceRoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'name' => $this->resource->name,
            'layout' => $this->resource->layout,
            'capacity' => (int) $this->resource->capacity,
            'surface_sqm' => $this->resource->surface_sqm !== null ? (float) $this->resource->surface_sqm : null,
            'equipment' => $this->resource->equipment,
            'hourly_rate' => (string) $this->resource->hourly_rate,
            'daily_rate' => $this->resource->daily_rate !== null ? (string) $this->resource->daily_rate : null,
            'is_active' => (bool) $this->resource->is_active,
        ];
    }
}
