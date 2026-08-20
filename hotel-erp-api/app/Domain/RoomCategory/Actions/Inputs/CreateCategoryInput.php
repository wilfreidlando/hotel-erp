<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions\Inputs;

use App\Http\Requests\Api\V1\RoomCategory\CreateRoomCategoryRequest;

/**
 * Input DTO for creating a room category.
 */
final readonly class CreateCategoryInput
{
    /**
     * @param  array<string>|null  $photos
     */
    public function __construct(
        public string $name,
        public ?string $description,
        public ?string $commercial_description,
        public int $standard_capacity,
        public float $base_rate,
        public ?array $photos,
        public string $status,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreateRoomCategoryRequest $request): self
    {
        return new self(
            name: $request->validated('name'),
            description: $request->validated('description'),
            commercial_description: $request->validated('commercial_description'),
            standard_capacity: (int) $request->validated('standard_capacity', 2),
            base_rate: (float) $request->validated('base_rate', 0.00),
            photos: $request->validated('photos'),
            status: $request->validated('status', 'active'),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
