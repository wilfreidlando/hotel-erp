<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Events\EstablishmentActivated;
use App\Domain\Establishment\Exceptions\EstablishmentNotReadyException;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;

/**
 * Transitions an establishment from DRAFT to ACTIVE.
 *
 * Vol.1 §Module 1 Règle de gestion:
 *   "Un établissement ne peut être mis en exploitation tant que
 *    sa devise et ses taxes ne sont pas définies."
 *
 * The action enforces the rule: an establishment with a missing
 * `tax_id` or empty `currency` cannot be activated — the caller
 * must finish onboarding (collect legal info, set tax regime)
 * before re-attempting.
 */
final class ActivateEstablishmentAction extends BaseAction
{
    public function execute(Establishment $establishment, string $actorId): Establishment
    {
        $missing = [];
        if (empty($establishment->tax_id)) {
            $missing[] = 'tax_id';
        }
        if (empty($establishment->currency)) {
            $missing[] = 'currency';
        }
        if ($missing !== []) {
            throw new EstablishmentNotReadyException(
                $establishment->id,
                $missing,
                'Establishment cannot be activated: missing required regulatory fields.'
            );
        }

        if ($establishment->status === Establishment::STATUS_ACTIVE) {
            return $establishment;
        }

        $previous = $establishment->status;
        $establishment->status = Establishment::STATUS_ACTIVE;
        $establishment->save();

        $this->emit(new EstablishmentActivated(
            establishment: $establishment,
            previousStatus: $previous,
            actorId: $actorId,
        ));

        return $establishment;
    }
}
