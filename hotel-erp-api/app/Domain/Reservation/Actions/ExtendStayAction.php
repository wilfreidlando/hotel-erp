<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\ModificationPolicy;
use App\Domain\Establishment\Support\NightCalculator;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Reservation\Actions\Inputs\QuoteRequestInput;
use App\Domain\Reservation\Events\StayExtended;
use App\Domain\Reservation\Exceptions\ModificationNotAllowedException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * Module 9 — Extend a reservation's stay.
 *
 * Sprint B2 — HOTFIX-CHECKLIST.md#c2.
 *
 * Pushes the check_out_date forward by `additional_nights`. New total
 * nights and a new Lamport seq are recomputed. The corresponding
 * {@see ReservationLine} for the last day is updated to match.
 *
 * **Pricing is now re-quoted on extension** (Sprint B2) so the
 * reservation's `total_amount` and the line's `line_total` reflect
 * the new nights. The caller does NOT need to re-quote themselves.
 *
 * Chantier 30 — jusqu'ici, une prolongation n'était jamais refusée
 * ni facturée, quelle que soit la `ModificationPolicy` active de
 * l'établissement. Consulte désormais `allow_date_change` (refus si
 * faux) et `min_hours_before_checkin` (refus si la prolongation est
 * demandée trop près de l'arrivée), et poste `modification_fee` au
 * folio si `fee_on_modification` — même patron que la pénalité
 * d'annulation dans `CancelReservationAction`.
 */
final class ExtendStayAction extends BaseAction
{
    public function __construct(
        private readonly QuoteReservationAction $quote,
        private readonly PersistReservationPricingAction $persistPricing,
        private readonly NightHoursResolver $nightHours,
        private readonly OpenFolioAction $openFolio,
        private readonly PostChargeAction $postCharge,
    ) {}

    public function execute(
        Reservation $reservation,
        int $additionalNights,
        string $actorId,
    ): Reservation {
        if ($additionalNights < 1) {
            throw new \InvalidArgumentException('additional_nights must be >= 1.');
        }

        return $this->transaction(function () use ($reservation, $additionalNights, $actorId): Reservation {
            if ($reservation->statusEnum()->isTerminal()) {
                throw new \DomainException(
                    "Cannot extend a reservation in terminal state '{$reservation->status->value}'."
                );
            }

            $policy = $this->activeModificationPolicy($reservation);
            $this->assertDateChangeAllowed($reservation, $policy);

            $previous = $reservation->check_out_date->toDateString();
            $newCheckout = CarbonImmutable::parse($reservation->check_out_date)
                ->addDays($additionalNights);

            $hours = $this->nightHours->resolve($reservation->establishment_id);
            $newNights = NightCalculator::count(
                checkInDate: CarbonImmutable::instance($reservation->check_in_date),
                checkOutDate: $newCheckout,
                checkInTime: $hours['check_in_time'],
                checkOutTime: $hours['check_out_time'],
            );

            $reservation->update([
                'check_out_date' => $newCheckout,
                'nights' => $newNights,
            ]);

            // Extend the last (or only) line covering the new date.
            $lastLine = $reservation->lines()
                ->orderByDesc('check_out_date')
                ->first();

            if ($lastLine !== null) {
                $lastLine->update([
                    'check_out_date' => $newCheckout,
                    'nights' => $newNights,
                ]);
            }

            // Sprint B2 — re-quote and persist the new price. The
            // rate engine sees the new dates and recomputes the
            // nightly breakdown (including any seasonal uplift on the
            // extension nights).
            // Chantier 5, Lot 7 — sans `rate_plan_id` (devis libre),
            // rien à rechiffrer ; même logique que la création.
            if ($reservation->rate_plan_id !== null) {
                $quote = $this->quote->execute(new QuoteRequestInput(
                    rate_plan_id: $reservation->rate_plan_id,
                    room_category_id: $reservation->room_category_id,
                    check_in_date: CarbonImmutable::instance($reservation->check_in_date),
                    check_out_date: $newCheckout,
                    adults: $reservation->adults,
                    children: $reservation->children,
                    child_ages: $reservation->child_ages,
                ));
                $this->persistPricing->apply($reservation->fresh(), $quote);
            }

            $fresh = $reservation->fresh('lines');

            $this->postModificationFee($fresh, $policy, $actorId);

            $this->emit(new StayExtended(
                reservation: $fresh,
                previousCheckOutDate: $previous,
                newCheckOutDate: $newCheckout->toDateString(),
                additionalNights: $additionalNights,
                actorId: $actorId,
            ));

            return $fresh;
        });
    }

    private function activeModificationPolicy(Reservation $reservation): ?ModificationPolicy
    {
        return ModificationPolicy::query()
            ->where('establishment_id', $reservation->establishment_id)
            ->where('is_active', true)
            ->first();
    }

    private function assertDateChangeAllowed(Reservation $reservation, ?ModificationPolicy $policy): void
    {
        if ($policy === null) {
            return;
        }

        if (! $policy->allow_date_change) {
            throw new ModificationNotAllowedException(
                'Le changement de dates n\'est pas autorisé par la politique de modification de cet établissement.',
            );
        }

        if ($this->isWithinModificationDeadline($reservation, $policy)) {
            throw new ModificationNotAllowedException(sprintf(
                'Cette modification doit intervenir au moins %d heure(s) avant l\'arrivée.',
                $policy->min_hours_before_checkin,
            ));
        }
    }

    private function isWithinModificationDeadline(Reservation $reservation, ModificationPolicy $policy): bool
    {
        if ($policy->min_hours_before_checkin <= 0) {
            return false;
        }

        return $this->hoursBeforeArrival($reservation) < $policy->min_hours_before_checkin;
    }

    /**
     * Whole hours between now and the reservation's check-in date.
     * Zero (not negative) once the arrival date has passed. Même
     * calcul que `CancelReservationAction::hoursBeforeArrival()`
     * (`diffInHours()` renvoie un float fractionnaire avec cette
     * version de Carbon — `floor()` avant le cast int est
     * nécessaire, pas une note de style).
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
                // varchar(64) sur folios.idempotency_key — un timestamp
                // ISO8601 avec offset dépasse la colonne une fois
                // combiné à l'UUID (trouvé en testant réellement ce
                // chemin pour la première fois, Chantier 30). Un
                // timestamp Unix reste unique à la seconde, largement
                // suffisant ici (une seule ouverture de folio par
                // modification).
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
