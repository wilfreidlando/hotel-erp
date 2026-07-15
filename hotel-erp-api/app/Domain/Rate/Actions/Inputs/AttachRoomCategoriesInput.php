<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Http\Requests\Api\V1\Rate\AttachRoomCategoriesRequest;

/**
 * Input DTO for syncing the room-category pivot of a rate plan.
 *
 * The Action's contract: it MUST take an array of UUIDs and
 * synchronise the pivot (`syncWithPivotValues()` semantics).
 *
 * @phpstan-type _ void
 */
final readonly class AttachRoomCategoriesInput
{
    /**
     * @param array<int,string> $room_category_ids
     */
    public function __construct(
        public array $room_category_ids,
        public string $actor_id,
    ) {}

    public static function fromRequest(AttachRoomCategoriesRequest $request): self
    {
        return new self(
            room_category_ids: array_values(array_map(
                'strval',
                (array) $request->validated('room_category_ids', [])
            )),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
