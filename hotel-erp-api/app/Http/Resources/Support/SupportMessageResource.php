<?php

declare(strict_types=1);

namespace App\Http\Resources\Support;

use App\Http\Resources\ApiResource;

/**
 * @mixin \App\Domain\Support\Models\SupportMessage
 */
final class SupportMessageResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'author_user_id' => $this->author_user_id,
            'author_kind' => $this->author_kind?->value,
            'body' => $this->body,
            'is_internal_note' => $this->is_internal_note,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
