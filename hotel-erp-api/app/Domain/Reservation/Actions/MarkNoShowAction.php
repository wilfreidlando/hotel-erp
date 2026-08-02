<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\NoShowPolicy;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Reservation\Events\ReservationNoShowMarked;
use App\Domain\Reservation\Exceptions\ReservationInvalidTransitionException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Module 9 — Mark a reservation as no-show.
 *
 * Allowed from CONFIRMED, GUARANTEED or CHECKED_IN (very late no-show
 * where the guest arrived long enough to be checked in and then
 * left). The room is released back to inventory, and — per
 * NoShowPolicy — a penalty is posted on the folio (Sprint M2-T6).
 *
 * NoShowPolicy.penalty_type drives the calculation:
 *   - 'first_night'  → nightly_rate (one night)
 *   - 'percent'      → nightly_rate * penalty_value / 100
 *   - 'fixed'        → penalty_value (as-is)
 *   - 'none'         → no charge posted
 *
 * The folio is opened on demand if no folio exists yet for the
 * reservation (some no-shows happen before any room charge).
 */
final class MarkNoShowAction extends BaseAction
{
    public function __construct(
        private readonly OpenFolioAction $openFolio,
        private readonly PostChargeAction $postCharge,
    ) {}

    public function execute(
        Reservation $reservation,
        string $actorId,
        ?string $reason = null,
    ): Reservation {
        return $this->transaction(function () use ($reservation, $actorId, $reason): Reservation {
            $current = $reservation->statusEnum();
            $target = ReservationStatus::NO_SHOW;

            if (! $current->canTransitionTo($target)) {
                throw new ReservationInvalidTransitionException($current, $target);
            }

            $reservation->update([
                'status' => $target,
                'cancellation_reason' => $reason ?? 'NO_SHOW',
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $actorId,
            ]);

            $reservation->lines()
                ->whereNotIn('status', ['DEPARTED', 'CANCELLED', 'NO_SHOW'])
                ->update(['status' => 'NO_SHOW']);

            $fresh = $reservation->fresh('lines');

            // Sprint M2-T6 — Post the no-show penalty on the folio.
            $this->postNoShowPenalty($fresh, $actorId);

            $this->emit(new ReservationNoShowMarked(
                reservation: $fresh,
                actorId: $actorId,
                reason: $reason,
            ));

            return $fresh;
        });
    }

    private function postNoShowPenalty(Reservation $reservation, string $actorId): void
    {
        $policy = NoShowPolicy::query()
            ->where('establishment_id', $reservation->establishment_id)
            ->where('is_active', true)
            ->first();

        if ($policy === null || $policy->penalty_type === NoShowPolicy::PENALTY_NONE) {
            return;
        }

        // Ensure a folio exists. (No-show can happen before check-in,
        // so the folio might not have been opened yet.)
        $folio = $reservation->folios()->first();
        if ($folio === null) {
            $folio = $this->openFolio->execute(new OpenFolioInput(
                establishment_id: $reservation->establishment_id,
                reservation_id: $reservation->id,
                guest_id: $reservation->guest_id,
                currency: $reservation->currency,
                opened_by_user_id: $actorId,
                idempotency_key: sprintf('noshow:%s', $reservation->id),
            ));
        }

        $line = $reservation->lines()->whereNotNull('room_id')->first()
            ?? $reservation->lines()->first();

        if ($line === null) {
            return; // no line to base the penalty on
        }

        $nightlyCents = (int) round(((float) $line->nightly_rate) * 100);
        $feeCents = match ($policy->penalty_type) {
            NoShowPolicy::PENALTY_FIRST_NIGHT => $nightlyCents,
            NoShowPolicy::PENALTY_PERCENT => (int) round($nightlyCents * ((float) $policy->penalty_value / 100)),
            NoShowPolicy::PENALTY_FIXED => (int) round(((float) $policy->penalty_value) * 100),
            default => 0,
        };

        if ($feeCents <= 0) {
            return;
        }

        $this->postCharge->execute(new PostChargeInput(
            folio_id: $folio->id,
            description: sprintf(
                'Pénalité no-show (%s, 1 nuit)',
                $policy->code,
            ),
            unit_price_cents: $feeCents,
            quantity: 1,
            source: FolioChargeSource::MANUAL,
            source_reference: 'no-show:'.Carbon::now()->toDateString(),
            source_refs: ['reservation_line_id' => $line->id],
            posted_by_user_id: $actorId,
        ));
    }
}