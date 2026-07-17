<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Actions\Inputs;

use Illuminate\Http\Request;

/**
 * Transport DTO for creating a housekeeping task.
 *
 * `actor_id` and `establishment_id` are server-resolved (Sanctum
 * token + X-Establishment-Id header) — never sent by the client.
 */
final readonly class CreateHousekeepingTaskInput
{
    public function __construct(
        public string $room_id,
        public string $type,
        public string $priority,
        public string $scheduled_date,
        public ?string $scheduled_window_start,
        public ?string $scheduled_window_end,
        public ?string $assigned_to_user_id,
        public ?string $notes,
        public string $actor_id,
        public string $establishment_id,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $data = $request->validated();

        return new self(
            room_id: (string) $data['room_id'],
            type: (string) ($data['type'] ?? 'STANDARD_CLEAN'),
            priority: (string) ($data['priority'] ?? 'NORMAL'),
            scheduled_date: (string) $data['scheduled_date'],
            scheduled_window_start: $data['scheduled_window_start'] ?? null,
            scheduled_window_end: $data['scheduled_window_end'] ?? null,
            assigned_to_user_id: $data['assigned_to_user_id'] ?? null,
            notes: $data['notes'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            establishment_id: (string) $request->header('X-Establishment-Id'),
        );
    }
}
