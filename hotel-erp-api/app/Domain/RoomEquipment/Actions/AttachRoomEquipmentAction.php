<?php

declare(strict_types=1);

namespace App\Domain\RoomEquipment\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Models\Equipment;
use App\Domain\RoomEquipment\Actions\Inputs\AttachRoomEquipmentInput;
use App\Domain\RoomEquipment\Models\RoomEquipment;
use App\Domain\Support\BaseAction;

/**
 * Phase 3 — Gestion de l'équipement réel d'une chambre.
 *
 * Distinct de `RoomCategory.equipment` (équipement type). L'équipement
 * réel porte un numéro de série, des notes, une quantité.
 *
 * Trouvé hors périmètre (Chantier 2, 22 août 2026), corrigé au
 * passage : cette classe et {@see DetachRoomEquipmentAction} vivaient
 * toutes les deux dans un même fichier `RoomEquipmentActions.php`
 * (nom au pluriel, ne correspondant au nom d'aucune des deux classes)
 * — PSR-4 ne peut pas les autocharger dans cette configuration.
 * `RoomAmenityController` les importe par leur nom de classe correct
 * depuis toujours ; toute requête réelle vers
 * `POST establishment/rooms/{id}/equipment` échouait avec « Target
 * class does not exist », invisible sans l'exercer. Scindé en deux
 * fichiers, un par classe — même convention que le reste du dépôt.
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
