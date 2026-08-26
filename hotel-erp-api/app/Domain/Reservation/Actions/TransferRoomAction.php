<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\ModificationPolicy;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Reservation\Events\RoomTransferred;
use App\Domain\Reservation\Exceptions\ModificationNotAllowedException;
use App\Domain\Reservation\Exceptions\ReservationUnavailableException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Room\Actions\ChangeRoomStatusAction;
use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;
use Carbon\Carbon;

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
 *
 * Chantier 30 — consulte désormais `ModificationPolicy.allow_room_change`
 * (refus si faux) et `min_hours_before_checkin`, et poste
 * `modification_fee` si `fee_on_modification` — même patron que
 * `ExtendStayAction`. Un transfert motivé par une défaillance de
 * l'hôtel (panne, plainte) reste possible : c'est à l'opérateur de
 * désactiver la politique ou d'y renoncer au cas par cas si elle est
 * mal calibrée pour ce genre de situation — cette Action ne distingue
 * pas la cause du transfert, seule la politique le fait.
 */
final class TransferRoomAction extends BaseAction
{
    public function __construct(
        private readonly ChangeRoomStatusAction $changeRoomStatus,
        private readonly LamportClock $lamportClock,
        private readonly OpenFolioAction $openFolio,
        private readonly PostChargeAction $postCharge,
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

            $policy = ModificationPolicy::query()
                ->where('establishment_id', $reservation->establishment_id)
                ->where('is_active', true)
                ->first();
            $this->assertRoomChangeAllowed($reservation, $policy);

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

            $this->postModificationFee($fresh, $policy, $actorId);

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

    private function assertRoomChangeAllowed(Reservation $reservation, ?ModificationPolicy $policy): void
    {
        if ($policy === null) {
            return;
        }

        if (! $policy->allow_room_change) {
            throw new ModificationNotAllowedException(
                'Le changement de chambre n\'est pas autorisé par la politique de modification de cet établissement.',
            );
        }

        if ($policy->min_hours_before_checkin > 0 && $this->hoursBeforeArrival($reservation) < $policy->min_hours_before_checkin) {
            throw new ModificationNotAllowedException(sprintf(
                'Cette modification doit intervenir au moins %d heure(s) avant l\'arrivée.',
                $policy->min_hours_before_checkin,
            ));
        }
    }

    /**
     * Whole hours between now and the reservation's check-in date.
     * Même calcul que `CancelReservationAction`/`ExtendStayAction`.
     */
    private function hoursBeforeArrival(Reservation $reservation): int
    {
        $now = Carbon::now();
        $checkIn = Carbon::parse($reservation->check_in_date)->startOfDay();

        if ($now->greaterThanOrEqualTo($checkIn)) {
            return 0;
        }

        return (int) floor($now->diffInHours($checkIn));
    }

    private function postModificationFee(?Reservation $reservation, ?ModificationPolicy $policy, string $actorId): void
    {
        if ($reservation === null || $policy === null || ! $policy->fee_on_modification) {
            return;
        }

        $feeCents = (int) round(((float) $policy->modification_fee) * 100);
        if ($feeCents <= 0) {
            return;
        }

        $folio = $reservation->folios()->first();
        if ($folio === null) {
            $folio = $this->openFolio->execute(new OpenFolioInput(
                establishment_id: $reservation->establishment_id,
                reservation_id: $reservation->id,
                guest_id: $reservation->guest_id,
                currency: $reservation->currency,
                opened_by_user_id: $actorId,
                // varchar(64) sur folios.idempotency_key — voir
                // ShortenStayAction/ExtendStayAction, même correctif.
                idempotency_key: sprintf('modification:%s:%d', $reservation->id, now()->timestamp),
            ));
        }

        $line = $reservation->lines()->whereNotNull('room_id')->first()
            ?? $reservation->lines()->first();

        $this->postCharge->execute(new PostChargeInput(
            folio_id: $folio->id,
            description: sprintf('Frais de modification (%s)', $policy->code),
            unit_price_cents: $feeCents,
            quantity: 1,
            tax_id: null,
            source: FolioChargeSource::MANUAL,
            source_reference: 'modification:'.Carbon::now()->toDateString(),
            source_refs: $line !== null ? ['reservation_line_id' => $line->id] : [],
            posted_by_user_id: $actorId,
        ));
    }
}