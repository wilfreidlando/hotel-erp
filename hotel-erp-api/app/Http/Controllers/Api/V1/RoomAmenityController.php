<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Room\Models\Room;
use App\Domain\Room\Actions\Inputs\UpdateRoomInput;
use App\Domain\Room\Actions\UpdateRoomAction;
use App\Domain\RoomEquipment\Actions\AttachRoomEquipmentAction;
use App\Domain\RoomEquipment\Actions\DetachRoomEquipmentAction;
use App\Domain\RoomEquipment\Actions\Inputs\AttachRoomEquipmentInput;
use App\Domain\RoomEquipment\Models\RoomEquipment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Room\UpdateRoomCoordinatesRequest;
use App\Http\Resources\Room\RoomResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phase 3 — Endpoints spécifiques pour les aménagements de la chambre.
 *
 * L'équipement (CRUD) et les coordonnées du plan d'étage (PATCH ciblé)
 * ont leur propre contrôleur parce qu'ils n'entrent pas dans le pattern
 * CRUD générique de RoomController (le room_id est implicite dans
 * l'URL, et les payloads sont spécialisés).
 */
final class RoomAmenityController extends Controller
{
    public function __construct(
        private readonly AttachRoomEquipmentAction $attach,
        private readonly DetachRoomEquipmentAction $detach,
    ) {}

    /**
     * POST /establishment/rooms/{id}/equipment
     * Attache un équipement (upsert sur le couple room × equipment).
     */
    public function attachEquipment(Request $request, string $roomId): JsonResponse
    {
        $data = $request->validate([
            'equipment_id' => ['required', 'integer', 'exists:equipment,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'serial_number' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $re = $this->attach->execute(new AttachRoomEquipmentInput(
            room_id: $roomId,
            equipment_id: (string) $data['equipment_id'],
            quantity: (int) ($data['quantity'] ?? 1),
            serial_number: $data['serial_number'] ?? null,
            notes: $data['notes'] ?? null,
        ));

        return response()->json(['data' => $re], 201);
    }

    /**
     * DELETE /establishment/rooms/{roomId}/equipment/{equipmentId}
     */
    public function detachEquipment(string $roomId, string $equipmentId): JsonResponse
    {
        $this->detach->execute($roomId, $equipmentId);
        return response()->json(null, 204);
    }

    /**
     * PATCH /establishment/rooms/{id}/coordinates
     * Met à jour uniquement les coordonnées du plan d'étage. Pas un
     * PATCH complet du Room — c'est l'action de la gouvernante / du
     * directeur qui place la chambre sur le plan téléversé.
     */
    public function updateCoordinates(
        UpdateRoomCoordinatesRequest $request,
        string $roomId,
        UpdateRoomAction $update,
    ): JsonResponse {
        $room = Room::query()->findOrFail($roomId);

        $input = UpdateRoomInput::fromCoordinatesRequest($room, $request);
        $updated = $update->execute($room, $input);

        return (new RoomResource($updated))->response();
    }
}