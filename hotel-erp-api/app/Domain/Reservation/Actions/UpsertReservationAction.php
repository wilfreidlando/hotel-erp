<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Establishment\Support\NightCalculator;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Reservation\Actions\Inputs\CreateReservationInput;
use App\Domain\Reservation\Actions\Inputs\SyncReservationInput;
use App\Domain\Reservation\Exceptions\ReservationConflictException;
use App\Domain\Reservation\Exceptions\ReservationUnavailableException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Module 9 — PowerSync sync action for reservations.
 *
 * Mirrors the pattern used by {@see \App\Domain\Room\Actions\ChangeRoomStatusAction}:
 *   1. If `id` is provided and a row exists, apply LWW. If the
 *      incoming Lamport seq is older than the server's, raise
 *      {@see ReservationConflictException} (the caller decides
 *      whether to surface 409 or to silently skip).
 *   2. Otherwise create a new reservation with the provided id
 *      (clients generate UUID v7 offline per ADR-0003).
 *
 * Idempotency key wins over id when present: same key on the same
 * tenant → return the previously-created row.
 *
 * Chantier 5, Lot 7 (M9-É8) — la branche de création délègue
 * désormais entièrement à {@see CreateReservationAction} plutôt que
 * de dupliquer sa propre écriture partielle : l'ancienne version de
 * cette branche ne créait ni ligne de réservation
 * (`reservation->lines()->first()` levait ensuite pour tout transfert
 * de chambre), ni tarif (`total_amount`/`tax_amount` restaient à 0
 * indéfiniment), et ne vérifiait aucune disponibilité — une
 * réservation prise hors-ligne était acceptée sans savoir si la
 * catégorie avait encore une chambre libre (M9-6/M9-7). Une seule
 * Action fait autorité sur la création d'une réservation, que la
 * demande vienne d'un guichet en ligne ou d'une remontée hors-ligne.
 */
final class UpsertReservationAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
        private readonly CreateReservationAction $createReservation,
        private readonly CheckReservationAvailabilityAction $checkAvailability,
        private readonly NightHoursResolver $nightHours,
    ) {}

    public function execute(SyncReservationInput $input): Reservation
    {
        return $this->transaction(function () use ($input): Reservation {
            // Idempotency short-circuit.
            if ($input->idempotency_key !== null) {
                $existing = Reservation::query()
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $existing = null;
            if ($input->id !== null) {
                $existing = Reservation::query()->find($input->id);
            }

            if ($existing === null) {
                return $this->createReservation->execute(new CreateReservationInput(
                    reference: $input->reference,
                    source: $input->source,
                    channel: $input->channel,
                    guest_id: $input->guest_id,
                    guest_full_name: $input->guest_full_name,
                    guest_email: $input->guest_email,
                    guest_phone: $input->guest_phone,
                    guest_locale: $input->guest_locale,
                    guest_country_code: $input->guest_country_code,
                    check_in_date: $input->check_in_date,
                    check_out_date: $input->check_out_date,
                    adults: $input->adults,
                    children: $input->children,
                    infants: $input->infants,
                    room_category_id: $input->room_category_id,
                    rate_plan_id: $input->rate_plan_id,
                    currency: $input->currency,
                    special_requests: $input->special_requests,
                    metadata: $input->metadata,
                    // M9-É17 — l'acteur authentifié de la remontée
                    // (voir `SyncReservationsController::$actorId`),
                    // plus le littéral `null` d'origine : sans lui,
                    // `EnsureGuestNotBlacklistedAction` recevait une
                    // chaîne vide comme `actorId` et une dérogation
                    // liste noire échouait en base
                    // (`blacklist_waived_by_user_id` est une colonne
                    // UUID).
                    created_by_user_id: $input->actor_id,
                    created_offline: $input->created_offline,
                    terminal_id: $input->terminal_id,
                    idempotency_key: $input->idempotency_key,
                    lamport_seq: $input->lamport_seq,
                    // M9-27/M9-É17 — même dérogation tracée que le
                    // guichet en ligne, fournie dès la prise
                    // hors-ligne : `CreateReservationAction` appelle
                    // `EnsureGuestNotBlacklistedAction` qui refuse
                    // (BlacklistedGuestException) sans elle si le
                    // client est signalé.
                    blacklist_waiver_reason: $input->blacklist_waiver_reason,
                    id: $input->id,
                    status: ReservationStatus::tryFrom($input->status),
                ));
            } else {
                $incoming = [
                    'lamport_seq' => $input->lamport_seq,
                    'updated_at' => ($input->synced_at ?? \Carbon\Carbon::now())->toDateTimeString(),
                ];

                if (! $existing->isNewerThan($incoming)) {
                    throw new ReservationConflictException(
                        reservation: $existing,
                        incomingLamportSeq: $input->lamport_seq,
                    );
                }

                // M9-6/M9-7/M9-É8 — une modification qui déplace le
                // séjour (catégorie et/ou dates) consomme une
                // disponibilité différente de celle déjà tenue par
                // cette réservation : revalidée, en excluant la
                // réservation elle-même (elle ne doit jamais se
                // bloquer sa propre place). Une remontée qui ne
                // change ni catégorie ni dates ne revalide rien —
                // elle tient déjà son créneau, le revérifier serait
                // un faux rejet possible si l'inventaire a varié
                // entre-temps pour une raison sans rapport.
                $stayChanged = $input->room_category_id !== $existing->room_category_id
                    || ! $input->check_in_date->equalTo($existing->check_in_date)
                    || ! $input->check_out_date->equalTo($existing->check_out_date);

                if ($stayChanged && $input->room_category_id !== null) {
                    // Chantier 24 — M9-É18 : même verrou mutex que le
                    // chemin en ligne (CreateReservationAction), pour
                    // une garantie symétrique en ligne/hors-ligne.
                    \App\Domain\Room\Models\Room::query()
                        ->where('establishment_id', $existing->establishment_id)
                        ->where('room_category_id', $input->room_category_id)
                        ->lockForUpdate()
                        ->get();
                }

                if ($stayChanged
                    && $input->room_category_id !== null
                    && ! $this->checkAvailability->isAvailable(
                        $existing->establishment_id,
                        $input->room_category_id,
                        $input->check_in_date,
                        $input->check_out_date,
                        excludingReservationId: $existing->id,
                    )) {
                    throw new ReservationUnavailableException(
                        roomCategoryId: $input->room_category_id,
                        checkInDate: $input->check_in_date->toDateString(),
                        checkOutDate: $input->check_out_date->toDateString(),
                    );
                }

                $newLamport = $this->lamportClock->next($existing->establishment_id, 'reservations');
                $hours = $this->nightHours->resolve($existing->establishment_id);
                $existing->update([
                    'reference' => $input->reference,
                    'source' => $input->source,
                    'channel' => $input->channel,
                    'guest_full_name' => $input->guest_full_name,
                    'guest_email' => $input->guest_email,
                    'guest_phone' => $input->guest_phone,
                    'guest_locale' => $input->guest_locale,
                    'guest_country_code' => $input->guest_country_code,
                    'check_in_date' => $input->check_in_date,
                    'check_out_date' => $input->check_out_date,
                    'nights' => NightCalculator::count(
                        checkInDate: $input->check_in_date,
                        checkOutDate: $input->check_out_date,
                        checkInTime: $hours['check_in_time'],
                        checkOutTime: $hours['check_out_time'],
                    ),
                    'adults' => $input->adults,
                    'children' => $input->children,
                    'infants' => $input->infants,
                    'room_category_id' => $input->room_category_id,
                    'rate_plan_id' => $input->rate_plan_id,
                    'currency' => $input->currency,
                    'status' => $input->status,
                    'special_requests' => $input->special_requests,
                    'metadata' => $input->metadata,
                    'terminal_id' => $input->terminal_id,
                    'synced_at' => now(),
                    'lamport_seq' => max($newLamport, $input->lamport_seq),
                ]);

                return $existing->fresh('lines');
            }
        });
    }
}
