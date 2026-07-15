<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Maintenance\Models\MaintenanceTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property MaintenanceTicket $resource
 */
final class MaintenanceTicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'room_id' => $this->resource->room_id,
            'establishment_id' => $this->resource->establishment_id,
            'status' => $this->resource->status,
            'priority' => $this->resource->priority,
            'category' => $this->resource->category,
            'title' => $this->resource->title,
            'description' => $this->resource->description,
            'opened_by_user_id' => $this->resource->opened_by_user_id,
            'assigned_to_user_id' => $this->resource->assigned_to_user_id,
            'closed_by_user_id' => $this->resource->closed_by_user_id,
            'opened_at' => $this->resource->opened_at?->toIso8601String(),
            'resolved_at' => $this->resource->resolved_at?->toIso8601String(),
            'closed_at' => $this->resource->closed_at?->toIso8601String(),
            'resolution_note' => $this->resource->resolution_note,
        ];
    }
}
