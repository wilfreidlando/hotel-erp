<?php

declare(strict_types=1);

namespace App\Domain\Room\Actions;

use App\Domain\Room\Actions\Inputs\CreateRoomInput;
use App\Domain\Room\Events\RoomCreated;
use App\Domain\Room\Exceptions\RoomWithoutStructureException;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;

/**
 * Creates a new room within the current establishment.
 *
 * Chantier 16 — M1-7 : une chambre requiert un rattachement à un
 * bâtiment (et idéalement un étage). On refuse la création d'une
 * chambre sans `building` et `floor` — la structure physique doit
 * précéder les chambres (P1 étape 1, ET-3, ADR-0043).
 */
final class CreateRoomAction extends BaseAction
{
    public function execute(CreateRoomInput $input): Room
    {
        // M1-7 : la structure physique précède les chambres.
        // Une chambre sans bâtiment ni étage est une chambre « nulle part »,
        // inopérante pour l'attribution (M2), la facturation (M30) et le
        // room rack (M9). On refuse avant l'écriture.
        if ($input->building === null || $input->building === ''
            || $input->floor === null) {
            throw new RoomWithoutStructureException;
        }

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
