<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Events\RatePlanUpdated;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\BaseAction;

/**
 * Chantier 28 — M8-20 (D-078) : retire un tarif de la vente sans le
 * supprimer — un tarif archivé n'est plus jamais proposé au sélecteur
 * de réservation (`GetRatePlansAction`/`RatePlanSection`), mais reste
 * lisible pour l'historique des réservations qui l'ont utilisé
 * (M8-7 — une modification tarifaire n'affecte jamais les
 * réservations déjà confirmées).
 *
 * Idempotente. Pas de garde de politiques ici : archiver retire de la
 * vente, ça n'a jamais besoin d'être « complet ».
 */
final class ArchiveRatePlanAction extends BaseAction
{
    public function execute(RatePlan $plan, string $actorId): RatePlan
    {
        if ($plan->status === RatePlan::STATUS_ARCHIVED) {
            return $plan;
        }

        $plan->status = RatePlan::STATUS_ARCHIVED;
        $plan->save();

        $this->emit(new RatePlanUpdated(
            ratePlan: $plan,
            actorId: $actorId,
            establishmentId: $plan->establishment_id,
        ));

        return $plan;
    }
}
