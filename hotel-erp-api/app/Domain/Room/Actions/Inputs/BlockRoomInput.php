<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions\Inputs;

use App\Domain\Room\Models\BlockReason;
use App\Domain\Room\Models\RoomStatus;
use App\Http\Requests\Api\V1\Room\BlockRoomRequest;

/**
 * Input DTO for blocking a room.
 */
final readonly class BlockRoomInput
{
    public function __construct(
        public RoomStatus $blocked_status,
        public BlockReason $block_reason,
        public string $actor_id,
        public string|null $terminal_id,
        public string|null $reason_note,
        public \DateTimeInterface|null $blocked_until,
        public ?int $lamport_seq = null,
    ) {}

    public static function fromRequest(BlockRoomRequest $request): self
    {
        return new self(
            blocked_status: RoomStatus::tryFrom($request->validated('blocked_status', 'blocked'))
                ?? RoomStatus::BLOCKED,
            block_reason: BlockReason::tryFrom((string) $request->validated('block_reason', 'OTHER'))
                ?? BlockReason::OTHER,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            terminal_id: $request->validated('terminal_id'),
            reason_note: $request->validated('reason'),
            blocked_until: $request->validated('blocked_until')
                ? new \DateTime($request->validated('blocked_until'))
                : null,
            lamport_seq: $request->validated('lamport_seq') !== null
                ? (int) $request->validated('lamport_seq')
                : null,
        );
    }
}
