<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Models\GroupNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GroupNotification
 */
final class GroupNotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = $this->type instanceof NotificationType
            ? $this->type
            : null;
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'user_id' => $this->user_id,
            'type' => $this->type?->value ?? (string) $this->type,
            'type_label' => $type?->label() ?? (string) $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'payload' => $this->payload,
            'severity' => $this->severity,
            'route' => $this->route,
            'is_read' => $this->isRead(),
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
