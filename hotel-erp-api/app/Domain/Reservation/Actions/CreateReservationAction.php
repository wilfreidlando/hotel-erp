<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Actions\Inputs\CreateReservationInput;
use App\Domain\Reservation\Actions\Inputs\QuoteRequestInput;
use App\Domain\Reservation\Events\ReservationCreated;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Module 9 — Create a reservation.
 *
 * Sprint B2 — HOTFIX-CHECKLIST.md#c2: pricing is now persisted.
 *  - At create time, we call {@see QuoteReservationAction} to compute
 *    the canonical price (per-night breakdown + taxes) and then
 *    {@see PersistReservationPricingAction} to apply it.
 *  - The reservation's `total_amount` / `tax_amount` columns are the
 *    authoritative accounting truth.
 *  - The line's `nightly_rate` and `line_total` are the
 *    granular detail for the folio.
 *
 * Other responsibilities:
 *   - Idempotency: when an `idempotency_key` is provided, dedupe
 *     within the tenant and return the previously-created row.
 *   - Master/line bootstrapping: create the master row and one
 *     default {@see ReservationLine} carrying the same date range.
 *     Real room assignment happens at check-in (line.room_id stays
 *     NULL until then).
 *   - Lamport allocation: ask the per-establishment counter for the
 *     next seq so concurrent offline writes still converge.
 *   - Domain event: emit {@see ReservationCreated} so availability
 *     recompute, channel-confirmation push, and BI listeners fire.
 *
 * Validation rules that need the DB (uniqueness, FK existence) are
 * the controller's job via {@see CreateReservationRequest}; this
 * action only enforces business invariants.
 */
final class CreateReservationAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
        private readonly QuoteReservationAction $quote,
        private readonly PersistReservationPricingAction $persistPricing,
    ) {}

    public function execute(CreateReservationInput $input): Reservation
    {
        return $this->transaction(function () use ($input): Reservation {
            // Idempotency: same key on the same tenant → same row.
            if ($input->idempotency_key !== null) {
                $existing = Reservation::query()
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $establishmentId = app(\App\Support\Tenancy\Contracts\TenancyContext::class)
                ->currentEstablishmentId();

            if ($establishmentId === null) {
                throw new \DomainException(
                    'Cannot create a reservation without an active TenancyContext establishment_id.'
                );
            }

            $nights = max(1, (int) $input->check_in_date->diffInDays($input->check_out_date));
            $lamportSeq = $this->lamportClock->next($establishmentId, 'reservations');

            // Sprint B2 — compute the canonical price BEFORE persisting.
            // If the rate engine raises (e.g. RatePlanNotFoundException),
            // the whole transaction rolls back and the caller gets a
            // clean 4xx response with the stable error code.
            $quoteResult = $this->quote->execute(new QuoteRequestInput(
                rate_plan_id: $input->rate_plan_id,
                room_category_id: $input->room_category_id,
                check_in_date: $input->check_in_date,
                check_out_date: $input->check_out_date,
                adults: $input->adults,
                children: $input->children,
            ));

            $reservation = Reservation::create([
                'establishment_id' => $establishmentId,
                'is_master' => true,
                'reference' => $input->reference,
                'source' => $input->source,
                'channel' => $input->channel,
                'guest_id' => $input->guest_id,
                'guest_full_name' => $input->guest_full_name,
                'guest_email' => $input->guest_email,
                'guest_phone' => $input->guest_phone,
                'guest_locale' => $input->guest_locale,
                'guest_country_code' => $input->guest_country_code,
                'check_in_date' => $input->check_in_date,
                'check_out_date' => $input->check_out_date,
                'nights' => $nights,
                'adults' => $input->adults,
                'children' => $input->children,
                'infants' => $input->infants,
                'room_category_id' => $input->room_category_id,
                'rate_plan_id' => $input->rate_plan_id,
                'currency' => $input->currency,
                'status' => ReservationStatus::DRAFT,
                'special_requests' => $input->special_requests,
                'metadata' => $input->metadata,
                'created_by_user_id' => $input->created_by_user_id,
                'created_offline' => $input->created_offline,
                'terminal_id' => $input->terminal_id,
                'synced_at' => $input->created_offline ? null : now(),
                'lamport_seq' => max($lamportSeq, $input->lamport_seq),
                'idempotency_key' => $input->idempotency_key,
                // Sprint B2 — the price is set by the persist step
                // below (it must reflect the same quote the caller
                // already saw).
                'total_amount' => 0,
                'tax_amount' => 0,
            ]);

            // One default line covering the whole stay — room_id
            // stays NULL until check-in (or pre-assignment).
            ReservationLine::create([
                'establishment_id' => $reservation->establishment_id,
                'reservation_id' => $reservation->id,
                'room_category_id' => $input->room_category_id,
                'guest_full_name' => $input->guest_full_name,
                'adults' => $input->adults,
                'children' => $input->children,
                'infants' => $input->infants,
                'check_in_date' => $input->check_in_date,
                'check_out_date' => $input->check_out_date,
                'nights' => $nights,
                'nightly_rate' => 0,
                'line_total' => 0,
                'currency' => $input->currency,
                'status' => 'EXPECTED',
                'created_offline' => $input->created_offline,
                'terminal_id' => $input->terminal_id,
                'synced_at' => $input->created_offline ? null : now(),
                'lamport_seq' => max($lamportSeq, $input->lamport_seq),
            ]);

            // Sprint B2 — now that the row + line exist, apply the
            // computed price to them. Uses the same transaction.
            $this->persistPricing->apply($reservation->fresh(), $quoteResult);

            $this->emit(new ReservationCreated(
                reservation: $reservation->fresh('lines'),
                actorId: (string) $input->created_by_user_id,
            ));

            return $reservation->fresh('lines');
        });
    }
}
