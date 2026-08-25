<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Configuration\Models\GuaranteePolicy;
use App\Domain\Reservation\Events\GuaranteeWaived;
use App\Domain\Reservation\Exceptions\GuaranteeRequiredException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\BaseAction;

/**
 * Module 9 — M9-13 : « Aucune chambre n'est remise sans garantie
 * valide, sauf dérogation managériale tracée ».
 *
 * Called by `CheckInOutController::checkIn()` before any side effect
 * (folio, room status, line assignment) so a refusal never leaves a
 * partial check-in behind.
 *
 * Chantier 30 — la règle M9-13 s'appliquait jusqu'ici uniformément à
 * tous les établissements, même ceux dont la `GuaranteePolicy` active
 * porte `guarantee_type = none` (aucune garantie exigée par choix de
 * l'établissement — cas réel : petite structure familiale). Consulte
 * désormais la politique : pas de garantie exigée du tout si aucune
 * politique active n'existe, ou si elle porte explicitement `none`.
 *
 * Four outcomes:
 *   - The establishment's active `GuaranteePolicy` requires no
 *     guarantee at all (absente, ou `guarantee_type = none`) → no-op.
 *   - The reservation already carries a valid guarantee
 *     ({@see Reservation::isGuaranteed()}) → no-op, returns the
 *     reservation unchanged.
 *   - No guarantee AND no waiver reason supplied → throws
 *     {@see GuaranteeRequiredException} (mapped to
 *     `ErrorCode::GUARANTEE_REQUIRED`, HTTP 422).
 *   - No guarantee but a waiver reason IS supplied → records the
 *     derogation (`guarantee_waived_by_user_id`,
 *     `guarantee_waiver_reason`, `guarantee_waived_at`) and emits
 *     {@see GuaranteeWaived} for the audit trail.
 *
 * Who is ALLOWED to supply a waiver reason is enforced upstream, in
 * `CheckInRequest::authorize()` (role check against the establishment
 * — chef de réception ou directeur). This Action does not re-check
 * roles: by the time it runs, the request has already been
 * authorized. Keeping the RBAC gate in the FormRequest (not
 * duplicated here) follows the same separation used everywhere else
 * in the codebase (e.g. `PostChargeAction` never re-checks roles
 * either — `PostFolioChargeRequest` does).
 */
final class EnsureCheckInGuaranteeAction extends BaseAction
{
    public function execute(
        Reservation $reservation,
        string $actorId,
        ?string $waiverReason = null,
    ): Reservation {
        $policy = GuaranteePolicy::query()
            ->where('establishment_id', $reservation->establishment_id)
            ->where('is_active', true)
            ->first();

        if ($policy === null || $policy->guarantee_type === GuaranteePolicy::TYPE_NONE) {
            return $reservation;
        }

        if ($reservation->isGuaranteed()) {
            return $reservation;
        }

        $reason = is_string($waiverReason) ? trim($waiverReason) : '';

        if ($reason === '') {
            throw new GuaranteeRequiredException(
                guaranteeType: $reservation->guarantee_type ?? 'NONE',
                message: sprintf(
                    "Reservation '%s' has no valid guarantee and check-in requires one, "
                    .'unless a traced managerial waiver (guarantee_waiver_reason) is provided '
                    .'by a chef de réception or a director.',
                    $reservation->id,
                ),
            );
        }

        return $this->transaction(function () use ($reservation, $actorId, $reason): Reservation {
            $reservation->update([
                'guarantee_waived_by_user_id' => $actorId,
                'guarantee_waiver_reason' => $reason,
                'guarantee_waived_at' => now(),
            ]);

            $fresh = $reservation->fresh();

            $this->emit(new GuaranteeWaived(
                reservation: $fresh,
                actorId: $actorId,
                reason: $reason,
            ));

            return $fresh;
        });
    }
}
