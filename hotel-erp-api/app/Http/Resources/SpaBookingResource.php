<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Services\Models\SpaBooking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SpaBooking $resource
 */
final class SpaBookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'service_id' => $this->resource->service_id,
            'practitioner_id' => $this->resource->practitioner_id,
            'resource_id' => $this->resource->resource_id,
            'reservation_id' => $this->resource->reservation_id,
            'guest_id' => $this->resource->guest_id,
            'guest_name' => $this->resource->guest_name,
            'scheduled_at' => $this->resource->scheduled_at?->toIso8601String(),
            'scheduled_end_at' => $this->resource->scheduled_end_at?->toIso8601String(),
            'status' => $this->resource->status,
            'folio_id' => $this->resource->folio_id,
            'total' => (string) $this->resource->total,
            'currency' => $this->resource->currency,
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
