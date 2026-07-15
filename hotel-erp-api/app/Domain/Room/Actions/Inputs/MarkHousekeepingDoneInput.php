<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions\Inputs;

use App\Http\Requests\Api\V1\Room\MarkHousekeepingDoneRequest;

final readonly class MarkHousekeepingDoneInput
{
    public function __construct(
        public string $room_id,
        public string $actor_id,
        public ?string $notes,
        public ?int $actual_minutes,
        public ?string $terminal_id = null,
        public ?int $lamport_seq = null,
    ) {}

    public static function fromRequest(MarkHousekeepingDoneRequest $request): self
    {
        return new self(
            room_id: (string) $request->validated('room_id'),
            actor_id: (string) $request->user()->getAuthIdentifier(),
            notes: $request->validated('notes'),
            actual_minutes: $request->validated('actual_minutes') !== null
                ? (int) $request->validated('actual_minutes')
                : null,
            terminal_id: $request->validated('terminal_id'),
            lamport_seq: $request->validated('lamport_seq') !== null
                ? (int) $request->validated('lamport_seq')
                : null,
        );
    }
}
