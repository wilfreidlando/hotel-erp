<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions\Inputs;

use App\Http\Requests\Api\V1\Maintenance\OpenMaintenanceTicketRequest;

/**
 * Input DTO for opening a maintenance ticket.
 */
final readonly class OpenMaintenanceTicketInput
{
    public function __construct(
        public string $room_id,
        public string $opened_by_user_id,
        public string $title,
        public string $description,
        public string $priority,
        public ?string $category = null,
        public ?string $assigned_to_user_id = null,
        public ?int $lamport_seq = null,
    ) {}

    public static function fromRequest(OpenMaintenanceTicketRequest $request): self
    {
        return new self(
            room_id: (string) $request->validated('room_id'),
            opened_by_user_id: (string) $request->user()->getAuthIdentifier(),
            title: (string) $request->validated('title'),
            description: (string) $request->validated('description'),
            priority: (string) $request->validated('priority', 'NORMAL'),
            category: $request->validated('category'),
            assigned_to_user_id: $request->validated('assigned_to_user_id'),
            lamport_seq: $request->validated('lamport_seq') !== null
                ? (int) $request->validated('lamport_seq')
                : null,
        );
    }
}
