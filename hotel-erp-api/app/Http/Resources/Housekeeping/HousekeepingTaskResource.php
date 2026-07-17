<?php

declare(strict_types=1);

namespace App\Http\Resources\Housekeeping;

use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Housekeeping\Models\HousekeepingTaskStatus;
use App\Domain\Housekeeping\Models\HousekeepingTaskType;
use App\Http\Resources\ApiResource;

/**
 * @mixin HousekeepingTask
 */
final class HousekeepingTaskResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var HousekeepingTask $this */
        $status = $this->statusEnum();
        $type = $this->typeEnum();

        return [
            'id' => $this->id,
            'room_id' => $this->room_id,
            'establishment_id' => $this->establishment_id,
            'assigned_to_user_id' => $this->assigned_to_user_id,
            'assigned_by_user_id' => $this->assigned_by_user_id,
            'status' => $this->status,
            'status_label' => $status->label(),
            'type' => $this->type,
            'type_label' => $type->label(),
            'priority' => $this->priority,
            'scheduled_date' => $this->scheduled_date?->toDateString(),
            'scheduled_window_start' => $this->scheduled_window_start,
            'scheduled_window_end' => $this->scheduled_window_end,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'inspected_at' => $this->inspected_at?->toIso8601String(),
            'inspected_by_user_id' => $this->inspected_by_user_id,
            'actual_minutes' => $this->actual_minutes,
            'notes' => $this->notes,
            'inspection_notes' => $this->inspection_notes,
            'products_used' => $this->products_used,
            'maintenance_ticket_id' => $this->maintenance_ticket_id,
            'is_terminal' => $status->isTerminal(),
            'is_anomaly_signaled' => $this->maintenance_ticket_id !== null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
