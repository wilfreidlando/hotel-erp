<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions\Inputs;

use App\Http\Requests\Api\V1\Room\AssignRoomRequest;

final readonly class AssignRoomInput
{
    public function __construct(
        public string $room_id,
        public string $reservation_id,
        public string $actor_id,
    ) {}

    public static function fromRequest(AssignRoomRequest $request): self
    {
        return new self(
            room_id: (string) $request->validated('room_id'),
            reservation_id: (string) $request->validated('reservation_id'),
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
