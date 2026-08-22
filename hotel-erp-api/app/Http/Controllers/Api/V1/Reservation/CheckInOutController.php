<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Reservation;

use App\Domain\Folio\Actions\CloseFolioAction;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Billing\Actions\ConsolidateFolioIntoInvoiceAction;
use App\Domain\Configuration\Models\EarlyLatePolicy;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Reservation\Actions\EnsureCheckInGuaranteeAction;
use App\Domain\Reservation\Actions\PostNightlyRoomChargeAction;
use App\Domain\Reservation\Events\CheckInCompleted;
use App\Domain\Reservation\Events\CheckOutCompleted;
use App\Domain\Reservation\Events\GuestCheckedIn;
use App\Domain\Reservation\Exceptions\InvalidReservationTransitionException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Actions\ChangeRoomStatusAction;
use App\Domain\Room\Actions\Inputs\ChangeRoomStatusInput;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Reservation\CheckInRequest;
use App\Http\Requests\Api\V1\Reservation\CheckOutRequest;
use App\Http\Resources\Reservation\ReservationResource;
use App\Support\Ids\UuidV7;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Sprint B1 + HOTFIX-CHECKLIST HF1bis:
 *
 * Check-in / check-out endpoints. They are the operational pivot of
 * the guest's stay:
 *
 *   CONFIRMED  ──check-in──▶  CHECKED_IN  ──check-out──▶  CHECKED_OUT
 *                                    │
 *                                    └── Folio OPEN ──▶  Folio CLOSED
 *                                    │                  (balance = 0)
 *                                    └── Room: VACANT_CLEAN → OCCUPIED_CLEAN
 *                                                          → VACANT_DIRTY
 *
 * Conventions (post HF1bis):
 *  - Idempotent: re-calling check-in / check-out on the wrong state
 *    returns the current state, not 500.
 *  - Reservations are loaded with `lockForUpdate()` to serialize
 *    concurrent check-in attempts (CK-T7).
 *  - Status transitions go through `canTransitionTo()` — a check-in
 *    on a CANCELLED reservation returns 409 INVALID_TRANSITION (CK-T6).
 *  - FormRequests `CheckInRequest` / `CheckOutRequest` replace the
 *    previous inline `$request->validate(...)` (CK-T3).
 *  - Three events emitted: `GuestCheckedIn`, `CheckInCompleted`,
 *    `CheckOutCompleted` — wire the listeners added in Sprint C5
 *    (loyalty) and HF1bis (housekeeping, satisfaction survey).
 */
final class CheckInOutController extends Controller
{
    public function __construct(
        private readonly OpenFolioAction $openFolio,
        private readonly CloseFolioAction $closeFolio,
        private readonly ChangeRoomStatusAction $changeRoomStatus,
        private readonly PostNightlyRoomChargeAction $postNightlyCharge,
        private readonly ConsolidateFolioIntoInvoiceAction $consolidateInvoice,
        private readonly PostChargeAction $postCharge,
        private readonly EnsureCheckInGuaranteeAction $ensureGuarantee,
        private readonly \App\Domain\Reservation\Actions\EnsureAllConsumptionImputedAction $ensureAllImputed,
    ) {}

    /**
     * POST /api/v1/reservations/{id}/check-in
     * Body: { room_id, expected_check_out_time?, idempotency_key?, guarantee_waiver_reason? }
     */
    public function checkIn(CheckInRequest $request, string $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id): JsonResponse {
            $reservation = Reservation::query()
                ->where('id', $id)
                ->with('lines')
                ->lockForUpdate()
                ->firstOrFail();

            $roomId = (string) $request->input('room_id');
            $actorId = (string) ($request->user()?->getAuthIdentifier() ?? UuidV7::fresh());

            // Idempotency — if the reservation is already CHECKED_IN, return it.
            if ($reservation->statusEnum() === ReservationStatus::CHECKED_IN) {
                return (new ReservationResource($reservation))->response();
            }

            // CK-T6: respect the state machine. Refuse impossible
            // transitions (e.g. CANCELLED → CHECKED_IN) with a stable
            // 4xx code instead of silently writing the row.
            if (! $reservation->statusEnum()->canTransitionTo(ReservationStatus::CHECKED_IN)) {
                throw new InvalidReservationTransitionException(
                    from: $reservation->statusEnum(),
                    to: ReservationStatus::CHECKED_IN,
                );
            }

            // M9-13 — no room is handed over without a valid
            // guarantee, unless a traced managerial waiver is
            // supplied (role already checked by
            // CheckInRequest::authorize()). Runs BEFORE any side
            // effect (folio, room status, line assignment) so a
            // refusal never leaves a partial check-in behind.
            $reservation = $this->ensureGuarantee->execute(
                $reservation,
                $actorId,
                $request->input('guarantee_waiver_reason'),
            );

            // Open the folio first (idempotent on idempotency_key +
            // unique (establishment, reservation)). HF1 T11.
            $folio = $this->openFolio->execute(new OpenFolioInput(
                establishment_id: $reservation->establishment_id,
                reservation_id: $reservation->id,
                guest_id: $reservation->guest_id,
                currency: $reservation->currency,
                opened_by_user_id: $actorId,
                idempotency_key: $request->input('idempotency_key'),
            ));

            // Move the room to OCCUPIED_CLEAN.
            /** @var Room $room */
            $room = Room::query()
                ->where('id', $roomId)
                ->where('establishment_id', $reservation->establishment_id)
                ->lockForUpdate()
                ->firstOrFail();
            $room->assertAssignable();
            $this->changeRoomStatus->execute($room, new ChangeRoomStatusInput(
                new_status: RoomStatus::OCCUPIED_CLEAN,
                actor_id: $actorId,
                terminal_id: $request->header('X-Terminal-Id'),
                reason: "Check-in reservation {$reservation->id}",
            ));

            // Persist the room_id on the reservation line + flip to ASSIGNED.
            $line = $reservation->lines()
                ->whereNull('room_id')
                ->orderBy('check_in_date')
                ->first();
            if ($line !== null) {
                $line->update([
                    'room_id' => $room->id,
                    'status' => 'ASSIGNED',
                ]);
            }

            // Transition the reservation to CHECKED_IN.
            $reservation->update([
                'status' => ReservationStatus::CHECKED_IN->value,
            ]);

            $fresh = $reservation->fresh('lines');

            // Sprint M2 — Post the FIRST night + tourist tax upfront
            // (M2-T2). Subsequent nights are posted by the night audit
            // job (M2-T1). Idempotent.
            if ($line !== null) {
                $this->postNightlyCharge->execute($line, CarbonImmutable::today(), $actorId);

                // M2-T5 — Early check-in fee, if the guest arrives
                // before the standard time (modulo grace period).
                $earlyFee = EarlyLatePolicy::query()
                    ->where('establishment_id', $reservation->establishment_id)
                    ->where('is_active', true)
                    ->first();
                if ($earlyFee !== null) {
                    $arrivalHour = (int) now()->format('G');
                    $nightlyCents = (int) round(((float) $line->nightly_rate) * 100);
                    $feeCents = $earlyFee->computeEarlyCheckinFeeCents($arrivalHour, $nightlyCents);
                    if ($feeCents > 0) {
                        $this->postCharge->execute(new PostChargeInput(
                            folio_id: $folio->id,
                            description: sprintf(
                                'Supplément early check-in (%dh, politique %s)',
                                $arrivalHour,
                                $earlyFee->code,
                            ),
                            unit_price_cents: $feeCents,
                            quantity: 1,
                            source: FolioChargeSource::MANUAL,
                            source_reference: 'early-checkin',
                            source_refs: ['reservation_line_id' => $line->id],
                            posted_by_user_id: $actorId,
                        ));
                    }
                }
            }

            // Emit domain events (Sprint C5 loyalty + HF1bis
            // housekeeping/satisfaction listeners subscribe here).
            event(new GuestCheckedIn($fresh, $actorId, $room->id));
            event(new CheckInCompleted(
                reservation: $fresh,
                folioId: $folio->id,
                roomId: $room->id,
                actorId: $actorId,
            ));

            return (new ReservationResource($fresh))->response();
        });
    }

    /**
     * POST /api/v1/reservations/{id}/check-out
     * Body: { actual_check_out_time?, idempotency_key?, force? }
     *
     * Refuses to close a folio with a non-zero balance (the operator
     * must post the missing payment first). Mapped to HTTP 409
     * `FOLIO_NOT_BALANCED` via bootstrap/app.php (HF1 T13).
     */
    public function checkOut(CheckOutRequest $request, string $id): JsonResponse
    {
        $reservation = Reservation::query()
            ->where('id', $id)
            ->with('lines', 'folios')
            ->firstOrFail();

        // Idempotency — already checked out? Return current state.
        if ($reservation->statusEnum() === ReservationStatus::CHECKED_OUT) {
            return (new ReservationResource($reservation))->response();
        }

        // CK-T6: state machine.
        if (! $reservation->statusEnum()->canTransitionTo(ReservationStatus::CHECKED_OUT)) {
            throw new InvalidReservationTransitionException(
                from: $reservation->statusEnum(),
                to: ReservationStatus::CHECKED_OUT,
            );
        }

        $actorId = (string) ($request->user()?->getAuthIdentifier() ?? UuidV7::fresh());

        // M2-T5 — Late check-out fee.
        //
        // M9 — Règle arbitrée (D-071) : le supplément n'existe QUE si
        // l'opérateur saisit une quantité (`late_checkout_hours`).
        // Aucune dérivation automatique — ni `now()`, ni
        // `actual_check_out_time`. Sans quantité saisie, aucune charge
        // n'est calculée ni créée, même si l'heure de départ enregistrée
        // dépasse l'heure de libération.
        //
        // La charge est postée sur le folio OUVERT dans sa propre
        // transaction (committée), AVANT la clôture. Si le supplément
        // déséquilibre le folio, la clôture refuse (409 FOLIO_NOT_BALANCED)
        // et l'opérateur enregistre le paiement, puis rappelle
        // check-out. La clé d'idempotence `late-checkout:{reservation}`
        // garantit qu'un rappel ne reposte pas la charge.
        $lateHours = (int) ($request->input('late_checkout_hours') ?? 0);
        if ($lateHours > 0) {
            $line = $reservation->lines()->whereNotNull('room_id')->first();
            $openFolio = $reservation->folios()->where('status', 'OPEN')->first();
            if ($line !== null && $openFolio !== null) {
                $latePolicy = EarlyLatePolicy::query()
                    ->where('establishment_id', $reservation->establishment_id)
                    ->where('is_active', true)
                    ->first();
                if ($latePolicy !== null) {
                    $feePerHourCents = (int) round(((float) $latePolicy->late_checkout_fee_per_hour) * 100);
                    $feeCents = $lateHours * $feePerHourCents;
                    if ($feeCents > 0) {
                        $this->postCharge->execute(new PostChargeInput(
                            folio_id: $openFolio->id,
                            description: sprintf(
                                'Supplément late check-out (%dh, politique %s)',
                                $lateHours,
                                $latePolicy->code,
                            ),
                            unit_price_cents: $feePerHourCents,
                            quantity: $lateHours,
                            source: FolioChargeSource::MANUAL,
                            source_reference: 'late-checkout',
                            source_refs: ['reservation_line_id' => $line->id],
                            posted_by_user_id: $actorId,
                            idempotency_key: "late-checkout:{$reservation->id}",
                        ));
                    }
                }
            }
        }

        return DB::transaction(function () use ($request, $id, $actorId): JsonResponse {
            $reservation = Reservation::query()
                ->where('id', $id)
                ->with('lines', 'folios')
                ->lockForUpdate()
                ->firstOrFail();

            // 0. Chantier 4 — M14-16/M14-É6 : le check-out ne peut être
            // finalisé tant qu'une consommation n'a pas été imputée
            // sur le folio. Avant même de tenter la clôture (qui ne
            // vérifie que l'équilibre, pas l'exhaustivité).
            $this->ensureAllImputed->execute($reservation->id);

            // 1. Close every open folio. Any non-zero balance throws
            // `FolioNotBalancedException` and rolls back the
            // transaction (the whole check-out fails atomically).
            $folios = $reservation->folios()->where('status', 'OPEN')->get();
            $closedFolioIds = [];
            foreach ($folios as $folio) {
                $this->closeFolio->execute($folio->id, $actorId);
                $closedFolioIds[] = $folio->id;
            }

            // 2. Move the physical room to VACANT_DIRTY (needs cleaning).
            $line = $reservation->lines()->whereNotNull('room_id')->first();
            $roomId = null;
            if ($line !== null && $line->room_id !== null) {
                /** @var Room $room */
                $room = Room::query()
                    ->where('id', $line->room_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $this->changeRoomStatus->execute($room, new ChangeRoomStatusInput(
                    new_status: RoomStatus::VACANT_DIRTY,
                    actor_id: $actorId,
                    terminal_id: $request->header('X-Terminal-Id'),
                    reason: "Check-out reservation {$reservation->id}",
                    lamport_seq: ((int) $room->lamport_seq) + 1,
                ));
                $roomId = $room->id;
            }

            // 3. Transition the reservation to CHECKED_OUT.
            $reservation->update([
                'status' => ReservationStatus::CHECKED_OUT->value,
            ]);

            $fresh = $reservation->fresh('lines');

            // 4. Sprint M2-T4 — Auto-generate the consolidated stay invoice
            // (draft state). The operator can review then explicitly
            // issue it via POST /billing/invoices/{id}/issue.
            $this->consolidateInvoice->execute($fresh);

            // Domain event — listeners may trigger satisfaction
            // survey, guest profile history update, etc. (Sprint M2).
            event(new CheckOutCompleted(
                reservation: $fresh,
                closedFolioIds: $closedFolioIds,
                actorId: $actorId,
            ));

            return (new ReservationResource($fresh))->response();
        });
    }
}