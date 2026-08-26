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
use App\Domain\Reservation\Events\StayShortened;
use App\Domain\Reservation\Exceptions\ModificationNotAllowedException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\BaseAction;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * Module 9 — Shorten a reservation's stay (early departure decided
 * ahead of check-out).
 *
 * Chantier 30 (25 août 2026), clarification du porteur produit sur
 * M6-É1 : la « politique de suspension de séjour » du catalogue M6
 * n'est pas un concept distinct — c'est un départ anticipé, symétrique
 * de la prolongation (`ExtendStayAction`). Elle est donc gouvernée par
 * la **même** `ModificationPolicy` (`allow_date_change`,
 * `min_hours_before_checkin`, `fee_on_modification`), pas par une
 * politique dédiée — `TransferSuspensionPolicy` est retirée (voir
 * D-082, fiche M06 § M6-É1).
 *
 * Un simple check-out anticipé (l'hôte part plus tôt, sans jamais
 * avoir annoncé le changement) n'a besoin d'aucune Action dédiée :
 * `CheckInOutController::checkOut()` clôt le séjour quel que soit
 * `check_out_date`, et la chambre redevient disponible dès que la
 * réservation quitte les statuts « occupants » (`holdsRoom()`). Cette
 * Action couvre le cas différent où la date de départ prévue est
 * corrigée **avant** le départ effectif — le pool de disponibilité
 * doit refléter le nouveau départ dès la décision, pas seulement au
 * moment du check-out.
 */
final class ShortenStayAction extends BaseAction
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
        int $fewerNights,
        string $actorId,
    ): Reservation {
        if ($fewerNights < 1) {
            throw new \InvalidArgumentException('fewer_nights must be >= 1.');
        }

        return $this->transaction(function () use ($reservation, $fewerNights, $actorId): Reservation {
            if ($reservation->statusEnum()->isTerminal()) {
                throw new \DomainException(
                    "Cannot shorten a reservation in terminal state '{$reservation->status->value}'."
                );
            }

            $policy = $this->activeModificationPolicy($reservation);
            $this->assertDateChangeAllowed($reservation, $policy);

            $previous = $reservation->check_out_date->toDateString();
            $newCheckout = CarbonImmutable::parse($reservation->check_out_date)
                ->subDays($fewerNights);

            $checkIn = CarbonImmutable::instance($reservation->check_in_date);
            if ($newCheckout->lessThanOrEqualTo($checkIn)) {
                throw new ModificationNotAllowedException(
                    'La nouvelle date de départ doit rester après la date d\'arrivée — le séjour ne peut pas tomber à zéro nuitée.',
                );
            }
            if ($newCheckout->startOfDay()->lessThan(CarbonImmutable::now()->startOfDay())) {
                throw new ModificationNotAllowedException(
                    'La nouvelle date de départ ne peut pas être dans le passé.',
                );
            }

            $hours = $this->nightHours->resolve($reservation->establishment_id);
            $newNights = NightCalculator::count(
                checkInDate: $checkIn,
                checkOutDate: $newCheckout,
                checkInTime: $hours['check_in_time'],
                checkOutTime: $hours['check_out_time'],
            );

            $reservation->update([
                'check_out_date' => $newCheckout,
                'nights' => $newNights,
            ]);

            $lastLine = $reservation->lines()
                ->orderByDesc('check_out_date')
                ->first();

            if ($lastLine !== null) {
                $lastLine->update([
                    'check_out_date' => $newCheckout,
                    'nights' => $newNights,
                ]);
            }

            if ($reservation->rate_plan_id !== null) {
                $quote = $this->quote->execute(new QuoteRequestInput(
                    rate_plan_id: $reservation->rate_plan_id,
                    room_category_id: $reservation->room_category_id,
                    check_in_date: $checkIn,
                    check_out_date: $newCheckout,
                    adults: $reservation->adults,
                    children: $reservation->children,
                    child_ages: $reservation->child_ages,
                ));
                $this->persistPricing->apply($reservation->fresh(), $quote);
            }

            $fresh = $reservation->fresh('lines');

            $this->postModificationFee($fresh, $policy, $actorId);

            $this->emit(new StayShortened(
                reservation: $fresh,
                previousCheckOutDate: $previous,
                newCheckOutDate: $newCheckout->toDateString(),
                fewerNights: $fewerNights,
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

    /**
     * Même patron que `ExtendStayAction`/`TransferRoomAction` — une
     * seule et même politique gouverne toute modification de séjour.
     */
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

        if ($policy->min_hours_before_checkin > 0 && $this->hoursBeforeArrival($reservation) < $policy->min_hours_before_checkin) {
            throw new ModificationNotAllowedException(sprintf(
                'Cette modification doit intervenir au moins %d heure(s) avant l\'arrivée.',
                $policy->min_hours_before_checkin,
            ));
        }
    }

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
                // ExtendStayAction/TransferRoomAction, même correctif.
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
