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
        public ?string $number,
        public ?int $floor,
        public ?string $building,
        public ?string $wing,
        public ?float $area_sqm,
        public ?int $max_occupancy,
        public ?string $bed_type,
        public ?string $room_category_id,
        public ?string $notes,
        public string $actor_id,
        public ?int $lamport_seq = null,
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

    /**
     * Construit un input pour mettre à jour uniquement les coordonnées
     * de plan d'étage (M2-19). Toutes les autres valeurs sont reprises
     * de la chambre existante — PATCH ciblé, pas full-update.
     */
    public static function fromCoordinatesRequest(
        \App\Domain\Room\Models\Room $room,
        \App\Http\Requests\Api\V1\Room\UpdateRoomCoordinatesRequest $request,
    ): self {
        $validated = $request->validated();
        return new self(
            number: $room->number,
            floor: array_key_exists('floor', $validated) ? $validated['floor'] : $room->floor,
            building: array_key_exists('building', $validated) ? $validated['building'] : $room->building,
            wing: array_key_exists('wing', $validated) ? $validated['wing'] : $room->wing,
            area_sqm: $room->area_sqm,
            max_occupancy: $room->max_occupancy,
            bed_type: $room->bed_type->value,
            room_category_id: $room->room_category_id,
            notes: $room->notes,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            // PATCH ciblé sur les coords de plan
            // (conservé pour usage futur — les coordonnées sont dans
            //  UpdateRoomInput générique via `floor_plan_x` etc.)
            lamport_seq: null,
        );
    }
}
