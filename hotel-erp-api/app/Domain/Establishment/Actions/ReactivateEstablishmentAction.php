<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Events\EstablishmentReactivated;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;

/**
 * Chantier 16 — Outillage M1 (M1-15 : réouverture automatique).
 *
 * Fait passer un établissement de `STATUS_PAUSED` à `STATUS_ACTIVE`.
 * Émet `EstablishmentReactivated` (à écouter pour informer le groupe
 * et notifier les réservations précédemment marquées en
 * `pending_reallocation` — leur sort est à arbitrer côté opérateur).
 *
 * Idempotent : un établissement déjà `ACTIVE` est retourné tel quel.
 *
 * Référence : M1-15, ADR-0043 §3.1.
 */
final class ReactivateEstablishmentAction extends BaseAction
{
    public function execute(Establishment $establishment, ?string $actorId = null): Establishment
    {
        if ($establishment->status === Establishment::STATUS_ACTIVE) {
            return $establishment;
        }

        $previous = $establishment->status;
        $establishment->status = Establishment::STATUS_ACTIVE;
        $establishment->save();

        $this->emit(new EstablishmentReactivated(
            establishment: $establishment,
            previousStatus: $previous,
            actorId: $actorId ?? 'system:scheduler',
        ));

        return $establishment;
    }
}
