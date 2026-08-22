<?php

declare(strict_types=1);

namespace App\Domain\RoomEquipment\Actions;

use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\DB;

/**
 * Phase 3 — Retire un équipement réel d'une chambre.
 *
 * Voir {@see AttachRoomEquipmentAction} pour le contexte du découpage
 * en deux fichiers (Chantier 2, 22 août 2026).
 */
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
