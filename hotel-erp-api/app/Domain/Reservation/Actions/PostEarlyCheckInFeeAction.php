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
 * Chantier 8 — C7/C8 (M14-É5, M2-T5) : la règle du supplément early
 * check-in vivait entièrement dans
 * {@see \App\Http\Controllers\Api\V1\Reservation\CheckInOutController::checkIn()} —
 * résolution de la politique, calcul du supplément, décision de le
 * poster ou non. Extraite telle quelle (aucun changement de
 * comportement), pour être vérifiable sans passer par HTTP.
 *
 * Sans politique active ou sans supplément dû (dans la période de
 * grâce), ne poste rien — silencieux par construction, pas une erreur.
 */
final class PostEarlyCheckInFeeAction extends BaseAction
{
    public function __construct(
        private readonly PostChargeAction $postCharge,
    ) {}

    public function execute(
        ReservationLine $line,
        string $establishmentId,
        string $folioId,
        string $actorId,
        int $arrivalHour,
    ): void {
        $policy = EarlyLatePolicy::query()
            ->where('establishment_id', $establishmentId)
            ->where('is_active', true)
            ->first();

        if ($policy === null) {
            return;
        }

        $nightlyCents = (int) round(((float) $line->nightly_rate) * 100);
        $feeCents = $policy->computeEarlyCheckinFeeCents($arrivalHour, $nightlyCents);
        if ($feeCents <= 0) {
            return;
        }

        $this->postCharge->execute(new PostChargeInput(
            folio_id: $folioId,
            description: sprintf(
                'Supplément early check-in (%dh, politique %s)',
                $arrivalHour,
                $policy->code,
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
