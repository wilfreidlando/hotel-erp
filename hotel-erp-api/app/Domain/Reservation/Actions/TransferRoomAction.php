<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Events\RoomTransferred;
use App\Domain\Reservation\Exceptions\ReservationUnavailableException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Room\Actions\ChangeRoomStatusAction;
use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Module 9 — Transfer a reservation to a different room (rehousing).
 *
 * Typical reasons: a guest complaint, an HVAC issue, a VIP upgrade.
 * The previous room goes back to the inventory pool (DIRTY -> awaiting
 * housekeeping); the new room must currently be ASSIGNABLE.
 *
 * Sprint M3 — the previous room is now actively released to the
 * housekeeping queue (DIRTY status + reasons log) instead of being
 * silently abandoned. Otherwise the reception desk would see two rooms
 * marked OCCUPIED when only one actually has a guest.
 *
 * Targets a single {@see ReservationLine}; on a group booking only
 * the affected line is moved, the master is left alone.
 */
final class TransferRoomAction extends BaseAction
{
    public function __construct(
        private readonly ChangeRoomStatusAction $changeRoomStatus,
        private readonly LamportClock $lamportClock,
    ) {}

    public function execute(
        Reservation $reservation,
        string $newRoomId,
        string $actorId,
        ?string $reason = null,
    ): Reservation {
        return $this->transaction(function () use ($reservation, $newRoomId, $actorId, $reason): Reservation {
            /** @var ReservationLine|null $line */
            $line = $reservation->lines()->first();
            if ($line === null) {
                throw new \DomainException("Reservation {$reservation->id} has no line to transfer.");
            }

            $previousRoomId = $line->room_id;

            // Chantier 17 (M2), Vague 3 — verrou mutex sur la chambre
            // cible, même patron que AssignRoomToReservationAction :
            // deux transferts concurrents vers la même chambre ne
            // doivent jamais tous deux la trouver "assignable" avant
            // que l'un des deux ne l'ait effectivement occupée.
            /** @var Room $newRoom */
            $newRoom = Room::query()->where('id', $newRoomId)->lockForUpdate()->firstOrFail();

            if ($previousRoomId === $newRoom->id) {
                // No-op: same room.
                return $reservation->fresh('lines');
            }

            if (! $newRoom->isAssignable()) {
                throw new ReservationUnavailableException(
                    roomCategoryId: (string) ($newRoom->room_category_id ?? 'unknown'),
                    checkInDate: $line->check_in_date->toDateString(),
                    checkOutDate: $line->check_out_date->toDateString(),
                    message: "Room {$newRoom->id} is not assignable for rehousing.",
                );
            }

            // Sprint M3 — release the previous room to housekeeping.
            // Mark it DIRTY so housekeeping is notified, and skip
            // if the room no longer exists (rare race with manual room
            // deletion) or if it's already vacant (no transition needed).
            if ($previousRoomId !== null) {
                $previousRoom = Room::find($previousRoomId);
                if ($previousRoom !== null && $previousRoom->status === RoomStatus::OCCUPIED_CLEAN) {
                    // Chantier 17 (M2), Vague 3 — sans `lamport_seq`
                    // explicite, `ChangeRoomStatusAction` traite un
                    // input par défaut (`null` -> 0) comme "pas plus
                    // récent" dès que la chambre a déjà un
                    // `lamport_seq` positif (le cas normal), et
                    // ignore silencieusement l'écriture (LWW —
                    // `Room::isNewerThan()`). Le transfert semblait
                    // réussir (la ligne pointait vers la nouvelle
                    // chambre) alors que l'ancienne chambre restait
                    // occupée et la nouvelle restait vacante —
                    // exactement le risque de double attribution que
                    // la règle O-O doit empêcher. Découvert en
                    // écrivant la preuve de ce chantier.
                    $this->changeRoomStatus->execute($previousRoom, new ChangeRoomStatusInput(
                        new_status: RoomStatus::VACANT_DIRTY,
                        actor_id: $actorId,
                        reason: $reason !== null && $reason !== ''
                            ? "Rehousing: {$reason}"
                            : 'Rehousing to another room',
                        terminal_id: null,
                        lamport_seq: $this->lamportClock->next($previousRoom->establishment_id, 'rooms'),
                    ));
                }
            }

            $line->update([
                'room_id' => $newRoom->id,
                'status' => 'ASSIGNED',
            ]);

            // Mark the new room as occupied (the previous guest left).
            $this->changeRoomStatus->execute($newRoom, new ChangeRoomStatusInput(
                new_status: RoomStatus::OCCUPIED_CLEAN,
                actor_id: $actorId,
                reason: 'Rehousing from room '.$previousRoomId,
                terminal_id: null,
                lamport_seq: $this->lamportClock->next($newRoom->establishment_id, 'rooms'),
            ));

            $fresh = $reservation->fresh('lines');

            $this->emit(new RoomTransferred(
                reservation: $fresh,
                previousRoomId: (string) ($previousRoomId ?? ''),
                newRoomId: $newRoom->id,
                actorId: $actorId,
                reason: $reason,
            ));

            return $fresh;
        });
    }
}