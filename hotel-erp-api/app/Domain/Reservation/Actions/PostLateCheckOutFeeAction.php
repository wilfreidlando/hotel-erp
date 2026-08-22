<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\EarlyLatePolicy;
use App\Domain\Folio\Actions\Inputs\PostChargeInput;
use App\Domain\Folio\Actions\PostChargeAction;
use App\Domain\Folio\Enums\FolioChargeSource;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Support\BaseAction;

/**
 * Chantier 8 — C7/C8 (M14-É5) : la règle du supplément late check-out
 * vivait entièrement dans
 * {@see \App\Http\Controllers\Api\V1\Reservation\CheckInOutController::checkOut()} —
 * extraite telle quelle, aucun changement de comportement.
 *
 * D-071 (journal-decisions.md) : le supplément n'existe QUE si
 * l'opérateur saisit une quantité d'heures — jamais dérivé de `now()`
 * ni de `actual_check_out_time`. `$lateHours` doit donc venir d'une
 * saisie explicite, jamais d'un calcul. `EarlyLatePolicy::computeLateCheckoutFeeCents()`
 * existe sur le modèle mais N'EST PAS le moteur de cette règle — D-071
 * le garde disponible pour un futur affichage d'information
 * uniquement. Ne pas le substituer ici sans un nouvel arbitrage.
 */
final class PostLateCheckOutFeeAction extends BaseAction
{
    public function __construct(
        private readonly PostChargeAction $postCharge,
    ) {}

    public function execute(
        ReservationLine $line,
        string $establishmentId,
        string $openFolioId,
        string $reservationId,
        string $actorId,
        int $lateHours,
    ): void {
        if ($lateHours <= 0) {
            return;
        }

        $policy = EarlyLatePolicy::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_active', true)
            ->first();

        if ($policy === null) {
            return;
        }

        $feePerHourCents = (int) round(((float) $policy->late_checkout_fee_per_hour) * 100);
        $feeCents = $lateHours * $feePerHourCents;
        if ($feeCents <= 0) {
            return;
        }

        $this->postCharge->execute(new PostChargeInput(
            folio_id: $openFolioId,
            description: sprintf(
                'Supplément late check-out (%dh, politique %s)',
                $lateHours,
                $policy->code,
            ),
            unit_price_cents: $feePerHourCents,
            quantity: $lateHours,
            source: FolioChargeSource::MANUAL,
            source_reference: 'late-checkout',
            source_refs: ['reservation_line_id' => $line->id],
            posted_by_user_id: $actorId,
            idempotency_key: "late-checkout:{$reservationId}",
        ));
    }
}
