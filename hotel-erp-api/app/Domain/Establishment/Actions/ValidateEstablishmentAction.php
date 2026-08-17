<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Events\EstablishmentValidated;
use App\Domain\Establishment\Exceptions\InvalidEstablishmentValidationStateException;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * SA-É2 (SA-10, SA-11) — le Super administrateur approuve un
 * établissement en attente.
 *
 * SA-13 : la validation ne vaut pas mise en exploitation. Cette
 * action retombe sur la même règle que `CreateEstablishmentAction` /
 * `ActivateEstablishmentAction` (devise + taxes définies → `active`,
 * sinon `draft`, en attente que le groupe termine la configuration).
 * Elle ne lève jamais d'erreur pour devise/taxes manquantes — ce
 * n'est pas la responsabilité de CETTE action, contrairement à
 * `ActivateEstablishmentAction`.
 */
final class ValidateEstablishmentAction extends BaseAction
{
    public function execute(Establishment $establishment, string $actorId): Establishment
    {
        return $this->transaction(function () use ($establishment, $actorId) {
            if (! $establishment->isPendingValidation()) {
                throw new InvalidEstablishmentValidationStateException(
                    "Establishment {$establishment->id} is not pending validation (status: {$establishment->status})."
                );
            }

            $establishment->status = empty($establishment->tax_id) || empty($establishment->currency)
                ? Establishment::STATUS_DRAFT
                : Establishment::STATUS_ACTIVE;
            $establishment->validated_at = Carbon::now();
            $establishment->validated_by = $actorId;
            $establishment->save();

            $this->emit(new EstablishmentValidated(
                establishmentId: $establishment->id,
                establishmentName: $establishment->name,
                groupId: $establishment->group_id,
                validatedByUserId: $actorId,
            ));

            return $establishment;
        });
    }
}
