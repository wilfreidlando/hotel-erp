<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Events\EstablishmentArchived;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;

/**
 * Archives an establishment (Vol.1 §Module 1).
 *
 * Archive is a soft-delete: the row stays in the table with
 * `status = archived`. Data is preserved for regulatory / audit
 * needs but the establishment is no longer accessible from the
 * operational APIs (see EstablishmentPolicy).
 */
final class ArchiveEstablishmentAction extends BaseAction
{
    public function execute(Establishment $establishment, string $actorId, ?string $reason = null): Establishment
    {
        if ($establishment->status === Establishment::STATUS_ARCHIVED) {
            return $establishment;
        }

        $previous = $establishment->status;
        $establishment->status = Establishment::STATUS_ARCHIVED;
        $establishment->save();

        $this->emit(new EstablishmentArchived(
            establishment: $establishment,
            previousStatus: $previous,
            actorId: $actorId,
            reason: $reason,
        ));

        return $establishment;
    }
}
