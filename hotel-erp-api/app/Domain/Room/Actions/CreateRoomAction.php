<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\CreateRoomInput;
use App\Domain\Room\Events\RoomCreated;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;

/**
 * Creates a new room within the current establishment.
 */
final class CreateRoomAction extends BaseAction
{
    public function execute(CreateRoomInput $input): Room
    {
        return $this->transaction(function () use ($input): Room {
            $room = Room::create([
                'number' => $input->number,
                'floor' => $input->floor,
                'building' => $input->building,
                'wing' => $input->wing,
                'area_sqm' => $input->area_sqm,
                'max_occupancy' => $input->max_occupancy,
                'bed_type' => $input->bed_type,
                'room_category_id' => $input->room_category_id,
                'notes' => $input->notes,
                'status' => RoomStatus::VACANT_CLEAN,
                'created_offline' => $input->created_offline,
                'terminal_id' => $input->terminal_id,
                'synced_at' => $input->created_offline ? null : now(),
            ]);

            $this->emit(new RoomCreated(
                room: $room,
                actorId: $input->actor_id,
            ));

            return $room;
        });
    }
}
