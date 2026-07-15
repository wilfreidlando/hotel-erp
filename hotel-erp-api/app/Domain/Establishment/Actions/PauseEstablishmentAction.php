<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Events\EstablishmentPaused;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;

/**
 * Transitions an establishment to PAUSED (out of season, etc.).
 *
 * Vol.1 §Module 1: "L'établissement peut être activé, mis en pause
 * (hors saison) ou archivé." PAUSED preserves the data; no soft
 * delete is performed. To permanently retire, use the
 * ArchiveEstablishmentAction.
 */
final class PauseEstablishmentAction extends BaseAction
{
    public function execute(Establishment $establishment, string $actorId, ?string $reason = null): Establishment
    {
        if ($establishment->status === Establishment::STATUS_PAUSED) {
            return $establishment;
        }

        $previous = $establishment->status;
        $establishment->status = Establishment::STATUS_PAUSED;
        $establishment->save();

        $this->emit(new EstablishmentPaused(
            establishment: $establishment,
            previousStatus: $previous,
            actorId: $actorId,
            reason: $reason,
        ));

        return $establishment;
    }
}
