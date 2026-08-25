<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Events\RatePlanUpdated;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\BaseAction;

/**
 * Chantier 30 (25 août 2026) — signalé par un test utilisateur réel :
 * un tarif archivé n'avait aucun chemin retour, ni écran ni API.
 * `PublishRatePlanAction` refuse délibérément de republier directement
 * un tarif archivé (archiver reste une décision délibérée, D-078) —
 * mais l'étape suivante qu'elle décrit elle-même dans son message
 * d'erreur (« repasser par brouillon d'abord ») n'existait nulle part.
 *
 * Cette action comble ce trou : archivé → brouillon uniquement. Le
 * tarif redevient ensuite publiable via `PublishRatePlanAction`, qui
 * revérifie les deux politiques obligatoires (M8-2/ADR-0044) — jamais
 * de raccourci archivé → actif direct.
 */
final class RestoreRatePlanToDraftAction extends BaseAction
{
    public function execute(RatePlan $plan, string $actorId): RatePlan
    {
        if ($plan->status === RatePlan::STATUS_DRAFT) {
            return $plan;
        }

        if ($plan->status !== RatePlan::STATUS_ARCHIVED) {
            throw new \DomainException(sprintf(
                "Rate plan '%s' is not archived — nothing to restore.",
                $plan->id,
            ));
        }

        $plan->status = RatePlan::STATUS_DRAFT;
        $plan->save();

        $this->emit(new RatePlanUpdated(
            ratePlan: $plan,
            actorId: $actorId,
            establishmentId: $plan->establishment_id,
        ));

        return $plan;
    }
}
