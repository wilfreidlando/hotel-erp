<?php

declare(strict_types=1);

namespace App\Domain\RoomEquipment\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Models\Equipment;
use App\Domain\RoomEquipment\Actions\Inputs\AttachRoomEquipmentInput;
use App\Domain\RoomEquipment\Models\RoomEquipment;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\DB;

/**
 * Phase 3 — Gestion de l'équipement réel d'une chambre.
 *
 * Distinct de `RoomCategory.equipment` (équipement type). L'équipement
 * réel porte un numéro de série, des notes, une quantité.
 */
final class AttachRoomEquipmentAction extends BaseAction
{
    public function execute(AttachRoomEquipmentInput $input): RoomEquipment
    {
        return $this->transaction(function () use ($input): RoomEquipment {
            $room = Room::query()->findOrFail($input->room_id);
            $equipment = Equipment::query()->findOrFail($input->equipment_id);
            $establishment = Establishment::query()->findOrFail($room->establishment_id);

            // Upsert : un même couple (room, equipment) est unique (PK composite).
            return RoomEquipment::updateOrCreate(
                [
                    'room_id' => $room->id,
                    'equipment_id' => $equipment->id,
                ],
                [
                    'establishment_id' => $establishment->id,
                    'quantity' => $input->quantity,
                    'serial_number' => $input->serial_number,
                    'notes' => $input->notes,
                ],
            );
        });
    }
}

final class DetachRoomEquipmentAction extends BaseAction
{
    public function execute(string $roomId, string $equipmentId): void
    {
        $this->transaction(function () use ($roomId, $equipmentId): void {
            DB::table('room_equipment')
                ->where('room_id', $roomId)
                ->where('equipment_id', $equipmentId)
                ->delete();
        });
    }
}