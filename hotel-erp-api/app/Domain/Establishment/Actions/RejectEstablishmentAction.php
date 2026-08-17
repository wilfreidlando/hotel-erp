<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Events\EstablishmentRejected;
use App\Domain\Establishment\Exceptions\InvalidEstablishmentValidationStateException;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * SA-É2 (SA-11) — le Super administrateur refuse un établissement en
 * attente. Motif obligatoire (« un refus silencieux est un défaut »,
 * processus P2) — le listener de `EstablishmentRejected` notifie le
 * groupe, jamais en option.
 */
final class RejectEstablishmentAction extends BaseAction
{
    public function execute(Establishment $establishment, string $reason, string $actorId): Establishment
    {
        return $this->transaction(function () use ($establishment, $reason, $actorId) {
            if (! $establishment->isPendingValidation()) {
                throw new InvalidEstablishmentValidationStateException(
                    "Establishment {$establishment->id} is not pending validation (status: {$establishment->status})."
                );
            }
            if (trim($reason) === '') {
                throw new InvalidArgumentException('A rejection reason is required (SA-11).');
            }

            $establishment->status = Establishment::STATUS_REJECTED;
            $establishment->rejected_at = Carbon::now();
            $establishment->rejection_reason = $reason;
            $establishment->save();

            $this->emit(new EstablishmentRejected(
                establishmentId: $establishment->id,
                establishmentName: $establishment->name,
                groupId: $establishment->group_id,
                reason: $reason,
                rejectedByUserId: $actorId,
            ));

            return $establishment;
        });
    }
}
