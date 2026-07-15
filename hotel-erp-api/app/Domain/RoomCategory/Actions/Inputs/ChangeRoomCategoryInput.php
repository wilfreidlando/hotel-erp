<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions\Inputs;

use App\Http\Requests\Api\V1\RoomCategory\ChangeRoomCategoryRequest;

final readonly class ChangeRoomCategoryInput
{
    public function __construct(
        public string $room_id,
        public string $new_category_id,
        public string $actor_id,
        public ?string $reason,
    ) {}

    public static function fromRequest(ChangeRoomCategoryRequest $request): self
    {
        return new self(
            room_id: (string) $request->validated('room_id'),
            new_category_id: (string) $request->validated('new_category_id'),
            actor_id: (string) $request->user()->getAuthIdentifier(),
            reason: $request->validated('reason'),
        );
    }
}
