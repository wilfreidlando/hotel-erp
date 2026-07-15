<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions\Inputs;

use App\Domain\Room\Models\RoomStatus;
use App\Http\Requests\Api\V1\Room\ChangeRoomStatusRequest;

/**
 * Input DTO for changing a room's status.
 */
final readonly class ChangeRoomStatusInput
{
    public function __construct(
        public RoomStatus $new_status,
        public string $actor_id,
        public string|null $terminal_id,
        public string|null $reason,
        public int|null $lamport_seq = null,
    ) {}

    public static function fromRequest(ChangeRoomStatusRequest $request): self
    {
        return new self(
            new_status: RoomStatus::from($request->validated('status')),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            terminal_id: $request->validated('terminal_id'),
            reason: $request->validated('reason'),
            lamport_seq: $request->validated('lamport_seq') !== null ? (int) $request->validated('lamport_seq') : null,
        );
    }
}
