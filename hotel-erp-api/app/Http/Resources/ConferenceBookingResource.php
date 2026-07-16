<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Services\Models\ConferenceBooking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ConferenceBooking $resource
 */
final class ConferenceBookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'room_id' => $this->resource->room_id,
            'reservation_id' => $this->resource->reservation_id,
            'event_id' => $this->resource->event_id,
            'company_id' => $this->resource->company_id,
            'company_name' => $this->resource->company_name,
            'status' => $this->resource->status,
            'starts_at' => $this->resource->starts_at?->toIso8601String(),
            'ends_at' => $this->resource->ends_at?->toIso8601String(),
            'expected_attendees' => (int) $this->resource->expected_attendees,
            'layout' => $this->resource->layout,
            'catering_package_ids' => $this->resource->catering_package_ids,
            'folio_id' => $this->resource->folio_id,
            'total' => (string) $this->resource->total,
            'currency' => $this->resource->currency,
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
