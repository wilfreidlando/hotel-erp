<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions\Inputs;

use App\Domain\Room\Models\RoomStatus;
use App\Http\Requests\Api\V1\Room\UnblockRoomRequest;

/**
 * Input DTO for unblocking a room.
 *
 * Vol.1 §Module 2:
 *   "Unblock returns the room to a usable state (default VACANT_CLEAN).
 *    The originating terminal and reason are persisted for audit."
 */
final readonly class UnblockRoomInput
{
    public function __construct(
        public string $actor_id,
        public RoomStatus $target_status,
        public ?string $terminal_id,
        public ?string $reason,
        public ?int $lamport_seq = null,
    ) {}

    public static function fromRequest(UnblockRoomRequest $request): self
    {
        return new self(
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            target_status: RoomStatus::tryFrom((string) $request->validated('target_status', 'VACANT_CLEAN'))
                ?? RoomStatus::VACANT_CLEAN,
            terminal_id: $request->validated('terminal_id'),
            reason: $request->validated('reason'),
            lamport_seq: $request->validated('lamport_seq') !== null
                ? (int) $request->validated('lamport_seq')
                : null,
        );
    }
}
