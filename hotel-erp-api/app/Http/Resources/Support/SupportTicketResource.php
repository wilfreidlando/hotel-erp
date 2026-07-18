<?php

declare(strict_types=1);

namespace App\Http\Resources\Support;

use App\Http\Resources\ApiResource;

/**
 * @mixin \App\Domain\Support\Models\SupportTicket
 */
final class SupportTicketResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'establishment_id' => $this->establishment_id,
            'created_by_user_id' => $this->created_by_user_id,
            'created_by' => $this->whenLoaded('createdBy', fn () => [
                'id' => $this->createdBy->id,
                'name' => $this->createdBy->name,
                'email' => $this->createdBy->email,
            ]),
            'assigned_to_user_id' => $this->assigned_to_user_id,
            'subject' => $this->subject,
            'category' => $this->category?->value,
            'category_label' => $this->category?->label(),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'priority' => $this->priority?->value,
            'priority_label' => $this->priority?->label(),
            'first_response_at' => $this->first_response_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'first_response_sla_breached' => $this->firstResponseSlaBreached(),
            'messages' => $this->whenLoaded('messages', fn () =>
                $this->messages
                    ->filter(fn ($m) => ! $m->is_internal_note)
                    ->map(fn ($m) => [
                        'id' => $m->id,
                        'author_user_id' => $m->author_user_id,
                        'author_kind' => $m->author_kind?->value,
                        'body' => $m->body,
                        'is_internal_note' => $m->is_internal_note,
                        'created_at' => $m->created_at?->toIso8601String(),
                    ])->values(),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
