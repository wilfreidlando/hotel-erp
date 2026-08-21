<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\CancellationPolicy;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Reservation\Events\ReservationCancelled;
use App\Domain\Reservation\Exceptions\ReservationInvalidTransitionException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Module 9 — Cancel a reservation.
 *
 * Cancellable from any non-terminal state (the state machine allows
 * → CANCELLED from DRAFT, PENDING, CONFIRMED, GUARANTEED,
 * CHECKED_IN — though "cancel from CHECKED_IN" is rare and may
 * require a manager override in practice).
 *
 * Side effect: marks all open lines CANCELLED. The room assignment
 * rollback is the responsibility of a listener on {@see
 * ReservationCancelled} (Module 2 dependency).
 *
 * M9-19 — Une annulation applique automatiquement la politique
 * d'annulation rattachée à l'établissement. Reproduit EXACTEMENT le
 * patron déjà en place dans {@see MarkNoShowAction} pour NoShowPolicy :
 * même transaction, même mécanique (ouvre le folio si besoin, poste la
 * pénalité via `PostChargeAction`), simplement adossé à
 * `CancellationPolicy` au lieu de `NoShowPolicy`.
 *
 * CancellationPolicy.penalty_type drive le calcul (valeurs propres à
 * CancellationPolicy — différentes de NoShowPolicy, vérifiées sur le
 * modèle, pas supposées identiques) :
 *   - 'percent' → pourcentage du montant total du séjour
 *     (`reservation.total_amount`) — un "50% du montant de la
 *     réservation" est le sens usuel d'une pénalité d'annulation en
 *     pourcentage, à distinguer du pourcentage d'UNE nuit utilisé par
 *     NoShowPolicy (un no-show est par nature un défaut sur une seule
 *     nuit ; une annulation porte sur le séjour entier). Ce choix de
 *     base n'est tranché par aucune règle M9 numérotée — signalé en
 *     zone ouverte de la fiche module (Q5) pour arbitrage produit.
 *   - 'fixed'   → penalty_value tel quel
 *   - 'nights'  → penalty_value nuits × tarif nuitée de la ligne
 *   - 'none'    → aucune charge
 *
 * Aucune pénalité n'est posée si :
 *   - aucune politique active n'existe pour l'établissement ;
 *   - l'annulation intervient dans la fenêtre d'annulation gratuite
 *     (`CancellationPolicy::isWithinFreeWindow()`).
 */
final class CancelReservationAction extends BaseAction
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
            $target = ReservationStatus::CANCELLED;

            if (! $current->canTransitionTo($target)) {
                throw new ReservationInvalidTransitionException($current, $target);
            }

            $reservation->update([
                'status' => $target,
                'cancelled_at' => now(),
                'cancelled_by_user_id' => $actorId,
                'cancellation_reason' => $reason,
            ]);

            // Roll up the lines: any non-terminal line becomes CANCELLED.
            $reservation->lines()
                ->whereNotIn('status', ['DEPARTED', 'CANCELLED', 'NO_SHOW'])
                ->update(['status' => 'CANCELLED']);

            $fresh = $reservation->fresh('lines');

            // M9-19 — Post the cancellation penalty on the folio, per
            // the establishment's CancellationPolicy.
            $this->postCancellationPenalty($fresh, $actorId);

            $this->emit(new ReservationCancelled(
                reservation: $fresh,
                actorId: $actorId,
                reason: $reason,
            ));

            return $fresh;
        });
    }

    private function postCancellationPenalty(Reservation $reservation, string $actorId): void
    {
        $policy = CancellationPolicy::query()
            ->where('establishment_id', $reservation->establishment_id)
            ->where('is_active', true)
            ->first();

        if ($policy === null || $policy->penalty_type === CancellationPolicy::PENALTY_NONE) {
            return;
        }

        $hoursBeforeArrival = $this->hoursBeforeArrival($reservation);

        if ($policy->isWithinFreeWindow($hoursBeforeArrival)) {
            return;
        }

        // Ensure a folio exists — a cancellation can happen before any
        // room charge was ever posted (e.g. cancelling a future
        // CONFIRMED reservation), so the folio might not be open yet.
        $folio = $reservation->folios()->first();
        if ($folio === null) {
            $folio = $this->openFolio->execute(new OpenFolioInput(
                establishment_id: $reservation->establishment_id,
                reservation_id: $reservation->id,
                guest_id: $reservation->guest_id,
                currency: $reservation->currency,
                opened_by_user_id: $actorId,
                idempotency_key: sprintf('cancellation:%s', $reservation->id),
            ));
        }

        $line = $reservation->lines()->whereNotNull('room_id')->first()
            ?? $reservation->lines()->first();

        if ($line === null) {
            return; // no line to base the penalty on
        }

        $nightlyCents = (int) round(((float) $line->nightly_rate) * 100);
        $totalCents = (int) round(((float) $reservation->total_amount) * 100);

        $feeCents = match ($policy->penalty_type) {
            CancellationPolicy::PENALTY_PERCENT => (int) round($totalCents * ((float) $policy->penalty_value / 100)),
            CancellationPolicy::PENALTY_FIXED => (int) round(((float) $policy->penalty_value) * 100),
            CancellationPolicy::PENALTY_NIGHTS => $nightlyCents * (int) round((float) $policy->penalty_value),
            default => 0,
        };

        if ($feeCents <= 0) {
            return;
        }

        $this->postCharge->execute(new PostChargeInput(
            folio_id: $folio->id,
            description: sprintf(
                'Pénalité annulation (%s)',
                $policy->code,
            ),
            unit_price_cents: $feeCents,
            quantity: 1,
            // `tax_id` doit être passé explicitement malgré sa valeur
            // par défaut `null` déclarée sur `PostChargeInput` — quirk
            // PHP 8.3 documenté sur la classe elle-même (paramètre
            // nommé après un paramètre optionnel intermédiaire) :
            // sans cet argument explicite, `ArgumentCountError` à
            // l'exécution malgré un défaut annoncé. Bug pré-existant
            // et systémique (les 3 autres appelants de
            // `PostChargeInput` dans ce dépôt l'omettent aussi et
            // sont potentiellement affectés de la même façon) —
            // corrigé ici seulement, dans le périmètre M9-19 ; les
            // autres appelants restent hors périmètre, signalés.
            tax_id: null,
            source: FolioChargeSource::MANUAL,
            source_reference: 'cancellation:'.Carbon::now()->toDateString(),
            source_refs: ['reservation_line_id' => $line->id],
            posted_by_user_id: $actorId,
        ));
    }

    /**
     * Whole hours between now and the reservation's check-in date.
     * Zero (not negative) once the arrival date has passed — a
     * cancellation on or after the arrival date is never inside a
     * "free cancellation" window.
     */
    private function hoursBeforeArrival(Reservation $reservation): int
    {
        $now = Carbon::now();
        $checkIn = Carbon::parse($reservation->check_in_date)->startOfDay();

        if ($now->greaterThanOrEqualTo($checkIn)) {
            return 0;
        }

        // Bug corrigé (chantier M9, 2026-08-21) : `diffInHours()`
        // renvoie un `float` avec cette version de Carbon (nombre
        // d'heures fractionnaires), pas un `int` — `TypeError` sur
        // le type de retour déclaré à chaque appel réel. Whole hours
        // only: une annulation à 47h59 du départ n'est pas "dans la
        // fenêtre de 48h".
        return (int) floor($now->diffInHours($checkIn));
    }
}
