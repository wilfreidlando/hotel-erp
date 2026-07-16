<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Services\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Event $resource
 */
final class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'name' => $this->resource->name,
            'kind' => $this->resource->kind,
            'starts_at' => $this->resource->starts_at?->toIso8601String(),
            'ends_at' => $this->resource->ends_at?->toIso8601String(),
            'conference_room_ids' => $this->resource->conference_room_ids,
            'company_id' => $this->resource->company_id,
            'resource_ids' => $this->resource->resource_ids,
            'contact_user_id' => $this->resource->contact_user_id,
            'status' => $this->resource->status,
            'notes' => $this->resource->notes,
            'total' => (string) $this->resource->total,
            'currency' => $this->resource->currency,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
