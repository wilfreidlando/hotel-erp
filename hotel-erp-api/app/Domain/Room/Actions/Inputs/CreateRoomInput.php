<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions\Inputs;

use App\Http\Requests\Api\V1\Room\CreateRoomRequest;

/**
 * Input DTO for creating a room.
 */
final readonly class CreateRoomInput
{
    /**
     * @param  array<string>|null  $photos
     */
    public function __construct(
        public string $number,
        public ?int $floor,
        public ?string $building,
        public ?string $wing,
        public ?float $area_sqm,
        public int $max_occupancy,
        public string $bed_type,
        public ?string $room_category_id,
        public ?string $notes,
        public bool $created_offline,
        public ?string $terminal_id,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreateRoomRequest $request): self
    {
        return new self(
            number: $request->validated('number'),
            floor: $request->validated('floor') !== null ? (int) $request->validated('floor') : null,
            building: $request->validated('building'),
            wing: $request->validated('wing'),
            area_sqm: $request->validated('area_sqm') !== null ? (float) $request->validated('area_sqm') : null,
            max_occupancy: (int) $request->validated('max_occupancy', 2),
            bed_type: $request->validated('bed_type', 'DOUBLE'),
            room_category_id: $request->validated('room_category_id'),
            notes: $request->validated('notes'),
            created_offline: (bool) $request->validated('created_offline', false),
            terminal_id: $request->validated('terminal_id'),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
