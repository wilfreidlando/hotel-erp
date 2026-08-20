<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions\Inputs;

use App\Http\Requests\Api\V1\RoomCategory\UpdateRoomCategoryRequest;

/**
 * Input DTO for updating a room category.
 */
final readonly class UpdateCategoryInput
{
    /**
     * @param  array<string>|null  $photos
     */
    public function __construct(
        public ?string $name,
        public ?string $description,
        public ?string $commercial_description,
        public ?int $standard_capacity,
        public ?float $base_rate,
        public ?array $photos,
        public ?string $status,
        public string $actor_id,
    ) {}

    public static function fromRequest(UpdateRoomCategoryRequest $request): self
    {
        $validated = $request->validated();

        return new self(
            name: $validated['name'] ?? null,
            description: $validated['description'] ?? null,
            commercial_description: $validated['commercial_description'] ?? null,
            standard_capacity: isset($validated['standard_capacity']) ? (int) $validated['standard_capacity'] : null,
            base_rate: isset($validated['base_rate']) ? (float) $validated['base_rate'] : null,
            photos: $validated['photos'] ?? null,
            status: $validated['status'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
