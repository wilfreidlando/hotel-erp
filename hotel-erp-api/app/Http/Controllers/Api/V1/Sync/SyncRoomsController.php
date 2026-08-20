<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Sync;

use App\Domain\Room\Actions\ChangeRoomStatusAction;
use App\Domain\Room\Actions\CreateRoomAction;
use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Actions\Inputs\CreateRoomInput;
use App\Domain\Room\Actions\UpdateRoomAction;
use App\Domain\Room\Actions\Inputs\UpdateRoomInput;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Room\CreateRoomRequest;
use App\Http\Requests\Api\V1\Room\UpdateRoomRequest;
use App\Http\Resources\Room\RoomResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PowerSync offline sync endpoint for rooms.
 *
 * Idempotent upsert: each payload includes a client-generated
 * idempotency key (`idempotency_key`) that makes the operation
 * safe to retry. Also accepts raw room arrays for bulk sync.
 *
 * POST /api/v1/sync/rooms
 * Body: { rooms: [...], terminal_id: "..." }
 */
final class SyncRoomsController extends Controller
{
    public function __construct(
        private readonly CreateRoomAction $createAction,
        private readonly UpdateRoomAction $updateAction,
        private readonly ChangeRoomStatusAction $changeStatusAction,
    ) {}

    /**
     * Bulk upsert rooms from a tablet/client.
     *
     * Supports two sync modes:
     *   - Upsert by id: if `id` is provided, update existing or create new
     *   - Offline-first: client sends full room state, server applies LWW
     *
     * Chantier 5, Lot 2 (ADR-0050 §2.4) : plus de transaction unique
     * enveloppant tout le lot — chaque Action se transactionne déjà
     * elle-même (`BaseAction::transaction()`), une ligne poison ne
     * doit jamais faire échouer des lignes sans lien entre elles.
     */
    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rooms' => ['required', 'array', 'min:1', 'max:500'],
            'rooms.*.id' => ['nullable', 'uuid'],
            // `sometimes` : une remontée de simple changement de statut
            // (Lot 2) ne renvoie pas forcément le numéro de chambre —
            // seule la création exige `number` (vérifié dans syncRoom()).
            'rooms.*.number' => ['sometimes', 'required', 'string', 'max:16'],
            'rooms.*.floor' => ['nullable', 'integer'],
            'rooms.*.building' => ['nullable', 'string', 'max:64'],
            'rooms.*.wing' => ['nullable', 'string', 'max:64'],
            'rooms.*.area_sqm' => ['nullable', 'numeric'],
            'rooms.*.max_occupancy' => ['nullable', 'integer'],
            'rooms.*.bed_type' => ['nullable', 'string', 'in:SINGLE,DOUBLE,TWIN,QUEEN,KING,SUITE'],
            'rooms.*.room_category_id' => ['nullable', 'uuid'],
            'rooms.*.status' => [
                'nullable',
                'string',
                // Chantier 17 — M2-É3 : `cleaning_in_progress` ajouté.
                // La source de vérité reste l'enum `RoomStatus` ; la
                // règle `in:` est reconstruite paresseusement à
                // chaque requête — coût négligeable, et garantit
                // qu'aucune valeur hors enum n'est acceptée en sync.
                'in:'.implode(',', array_map(fn (RoomStatus $s): string => $s->value, RoomStatus::cases())),
            ],
            'rooms.*.blocked_reason' => ['nullable', 'string'],
            'rooms.*.blocked_until' => ['nullable', 'date'],
            'rooms.*.notes' => ['nullable', 'string'],
            'rooms.*.created_offline' => ['nullable', 'boolean'],
            'rooms.*.synced_at' => ['nullable', 'date'],
            'rooms.*.lamport_seq' => ['nullable', 'integer'],
            'terminal_id' => ['nullable', 'string', 'max:64'],
        ]);

        $terminalId = $validated['terminal_id'] ?? null;
        // Écart trouvé le 9 août 2026 (session parcours-portails,
        // M-EX-13) : les deux appels plus bas passaient le littéral
        // `'sync'` comme `actor_id`, alors que la colonne
        // `room_status_history.changed_by_user_id` est une FK UUID —
        // la remontée hors-ligne échouait dès qu'un changement de
        // statut réel transitait par ici (jamais exercé avant cette
        // session, cf. M-EX-11/12 qui bloquaient tout ce qui précède).
        $actorId = (string) $request->user()?->getAuthIdentifier();
        $entities = [];
        $rejected = [];

        foreach ($validated['rooms'] as $roomData) {
            $result = $this->syncRoom($roomData, $terminalId, $actorId);
            if ($result['status'] === 'accepted') {
                $entities[] = $result['room'];
            } else {
                $rejected[] = [
                    'id' => $roomData['id'] ?? null,
                    'reason_code' => $result['reason_code'],
                    'message' => $result['message'],
                ];
            }
        }

        return response()->json([
            'data' => [
                'synced' => count($entities),
                'entities' => RoomResource::collection(collect($entities)),
                'rejected' => $rejected,
            ],
        ]);
    }

    /**
     * Sync a single room (create or update with LWW).
     *
     * Chantier 5, Lot 2 (ADR-0050 §2.3) : ne retourne plus jamais
     * silencieusement la ligne existante en cas de conflit — chaque
     * ligne du lot apparaît soit dans `entities`, soit dans
     * `rejected`, jamais absente des deux (corrige le silent-drop
     * trouvé le 18 août 2026 : un rejet LWW était auparavant renvoyé
     * comme un succès, sans aucun signal au client).
     *
     * @param array<string, mixed> $roomData
     * @return array{status: 'accepted', room: Room}|array{status: 'rejected', reason_code: string, message: string}
     */
    private function syncRoom(array $roomData, ?string $terminalId, string $actorId): array
    {
        $roomId = $roomData['id'] ?? null;
        $existingRoom = $roomId ? Room::find($roomId) : null;

        if ($existingRoom) {
            // LWW conflict resolution
            $incoming = [
                'lamport_seq' => $roomData['lamport_seq'] ?? 0,
                'updated_at' => $roomData['synced_at'] ?? now()->toDateTimeString(),
            ];

            // Écart trouvé et corrigé le 9 août 2026 (session
            // parcours-portails, M-EX-12 — invariant ADR-0004 violé
            // à l'exécution) : `Room::isNewerThan($incoming)` retourne
            // true quand L'ENTRANT est plus récent (voir son
            // docblock : « return true if incoming data is newer »).
            // Cette condition était inversée : une écriture entrante
            // plus récente (lamport_seq supérieur) était ignorée en
            // silence, et une écriture périmée pouvait écraser une
            // donnée plus fraîche — l'exact inverse de la
            // convergence par horloge logique voulue.
            if (! $existingRoom->isNewerThan($incoming)) {
                return [
                    'status' => 'rejected',
                    'reason_code' => 'LWW_STALE',
                    'message' => 'Cette chambre a été modifiée depuis un autre poste ; votre saisie locale est plus ancienne.',
                ];
            }

            // Update existing room
            $fillable = array_filter([
                'number' => $roomData['number'] ?? null,
                'floor' => $roomData['floor'] ?? null,
                'building' => $roomData['building'] ?? null,
                'wing' => $roomData['wing'] ?? null,
                'area_sqm' => $roomData['area_sqm'] ?? null,
                'max_occupancy' => $roomData['max_occupancy'] ?? null,
                'bed_type' => $roomData['bed_type'] ?? null,
                'room_category_id' => $roomData['room_category_id'] ?? null,
                'notes' => $roomData['notes'] ?? null,
                'blocked_reason' => $roomData['blocked_reason'] ?? null,
                'blocked_until' => $roomData['blocked_until'] ?? null,
            ], static fn ($v) => $v !== null);

            // Handle status change separately
            $newStatus = $roomData['status'] ?? null;
            if ($newStatus && $newStatus !== $existingRoom->status->value) {
                $changeInput = new ChangeRoomStatusInput(
                    new_status: RoomStatus::from($newStatus),
                    actor_id: $actorId,
                    terminal_id: $terminalId,
                    reason: 'Sync from offline terminal',
                    lamport_seq: $roomData['lamport_seq'] ?? null,
                );
                return ['status' => 'accepted', 'room' => $this->changeStatusAction->execute($existingRoom, $changeInput)];
            }

            $existingRoom->update($fillable + [
                'synced_at' => now(),
                'terminal_id' => $terminalId,
            ]);

            return ['status' => 'accepted', 'room' => $existingRoom->fresh()];
        }

        // Create new room — `number` est requis ici même si la règle
        // de validation ne l'impose plus que `sometimes` (une mise à
        // jour n'a pas besoin de le renvoyer, une création si).
        if (! isset($roomData['number'])) {
            return [
                'status' => 'rejected',
                'reason_code' => 'VALIDATION_FAILED',
                'message' => 'Le numéro de chambre est obligatoire pour créer une chambre.',
            ];
        }

        $createInput = new CreateRoomInput(
            number: $roomData['number'],
            floor: $roomData['floor'] ?? null,
            building: $roomData['building'] ?? null,
            wing: $roomData['wing'] ?? null,
            area_sqm: $roomData['area_sqm'] ?? null,
            max_occupancy: (int) ($roomData['max_occupancy'] ?? 2),
            bed_type: $roomData['bed_type'] ?? 'DOUBLE',
            room_category_id: $roomData['room_category_id'] ?? null,
            notes: $roomData['notes'] ?? null,
            created_offline: true,
            terminal_id: $terminalId,
            actor_id: $actorId,
        );

        return ['status' => 'accepted', 'room' => $this->createAction->execute($createInput)];
    }
}
