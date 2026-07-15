<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions\Inputs;

use App\Http\Requests\Api\V1\Room\UpdateRoomRequest;

/**
 * Input DTO for updating a room.
 */
final readonly class UpdateRoomInput
{
    public function __construct(
        public string|null $number,
        public int|null $floor,
        public string|null $building,
        public string|null $wing,
        public float|null $area_sqm,
        public int|null $max_occupancy,
        public string|null $bed_type,
        public string|null $room_category_id,
        public string|null $notes,
        public string $actor_id,
        public int|null $lamport_seq = null,
    ) {}

    public static function fromRequest(UpdateRoomRequest $request): self
    {
        return new self(
            number: $request->validated('number'),
            floor: $request->validated('floor') !== null ? (int) $request->validated('floor') : null,
            building: $request->validated('building'),
            wing: $request->validated('wing'),
            area_sqm: $request->validated('area_sqm') !== null ? (float) $request->validated('area_sqm') : null,
            max_occupancy: $request->validated('max_occupancy') !== null ? (int) $request->validated('max_occupancy') : null,
            bed_type: $request->validated('bed_type'),
            room_category_id: $request->validated('room_category_id'),
            notes: $request->validated('notes'),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            lamport_seq: $request->validated('lamport_seq') !== null ? (int) $request->validated('lamport_seq') : null,
        );
    }
}
