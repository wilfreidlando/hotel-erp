<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Complaint\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Complaint
 */
final class ComplaintResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'guest_id' => $this->guest_id,
            'reservation_id' => $this->reservation_id,
            'category' => $this->category,
            'severity' => $this->severity?->value ?? (string) $this->severity,
            'severity_label' => $this->severity?->label() ?? (string) $this->severity,
            'sla_hours' => $this->severity?->slaHours(),
            'description' => $this->description,
            'status' => $this->status?->value ?? (string) $this->status,
            'status_label' => $this->status?->label() ?? (string) $this->status,
            'is_terminal' => $this->status?->isTerminal() ?? false,
            'assigned_to_user_id' => $this->assigned_to_user_id,
            'sla_deadline_at' => $this->sla_deadline_at?->toIso8601String(),
            'is_overdue' => $this->sla_deadline_at?->isPast()
                && ! ($this->status?->isTerminal() ?? false),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'resolution_notes' => $this->resolution_notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}