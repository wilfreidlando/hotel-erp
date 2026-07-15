<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\UpdateRoomInput;
use App\Domain\Room\Models\Room;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Updates a room's attributes (not status — see ChangeRoomStatusAction).
 * Implements LWW conflict resolution via Lamport clock.
 */
final class UpdateRoomAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(Room $room, UpdateRoomInput $input): Room
    {
        return $this->transaction(function () use ($room, $input): Room {
            $fillable = array_filter([
                'number' => $input->number,
                'floor' => $input->floor,
                'building' => $input->building,
                'wing' => $input->wing,
                'area_sqm' => $input->area_sqm,
                'max_occupancy' => $input->max_occupancy,
                'bed_type' => $input->bed_type,
                'room_category_id' => $input->room_category_id,
                'notes' => $input->notes,
            ], static fn ($v) => $v !== null);

            // LWW conflict resolution
            $incoming = [
                'lamport_seq' => $input->lamport_seq ?? 0,
                'updated_at' => now()->toDateTimeString(),
            ];

            if (! $room->isNewerThan($incoming)) {
                // Incoming data is older — skip update, return current state
                return $room->fresh();
            }

            // Increment Lamport clock for this room
            $fillable['lamport_seq'] = $this->lamportClock->next($room->establishment_id, 'rooms');

            $room->update($fillable);

            return $room->fresh();
        });
    }
}
