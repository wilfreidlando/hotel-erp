<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Events\RatePlanPublished;
use App\Domain\Rate\Exceptions\RatePlanMissingPoliciesException;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\BaseAction;

/**
 * M8-2/M8-20 (D-078) — un tarif ne peut pas être publié sans
 * politique d'annulation ET de garantie.
 *
 * Action pure : prend un `RatePlan` existant, vérifie la présence
 * des deux FK obligatoires (`cancellation_policy_id` et
 * `guarantee_policy_id`), et fait passer `status` à `active`. Émet
 * `RatePlanPublished`.
 *
 * Idempotente : un tarif déjà publié est retourné tel quel (pas de
 * nouvel événement). Un tarif archivé ne peut pas être republié
 * directement — repasser par brouillon d'abord (pas de raccourci
 * archivé → actif, pour qu'un archivage reste une décision délibérée).
 *
 * Chantier 28 — réécrite : référençait `is_published`/`published_at`,
 * deux colonnes qui n'ont jamais existé dans le dépôt (M8-É9). Tout
 * appel échouait avec une `QueryException`. Pilote désormais `status`
 * (M8-20), le mécanisme réel posé par D-078.
 *
 * Référence : ADR-0044, M8-2, D-078.
 */
final class PublishRatePlanAction extends BaseAction
{
    public function execute(RatePlan $plan, ?string $actorId = null): RatePlan
    {
        if ($plan->status === RatePlan::STATUS_ACTIVE) {
            return $plan;
        }

        if ($plan->status === RatePlan::STATUS_ARCHIVED) {
            throw new \DomainException(sprintf(
                "Rate plan '%s' is archived — move it back to draft before publishing again.",
                $plan->id,
            ));
        }

        // Garde dure — ADR-0044 §3.2. On n'utilise pas de messages
        // creux type « renseignez ces champs » : l'opérateur sait ce
        // qu'il doit faire, l'erreur le lui dit explicitement.
        if ($plan->cancellation_policy_id === null) {
            throw new RatePlanMissingPoliciesException(
                'Pour publier ce tarif, indiquez une politique d\'annulation.',
            );
        }
        if ($plan->guarantee_policy_id === null) {
            throw new RatePlanMissingPoliciesException(
                'Pour publier ce tarif, indiquez une politique de garantie.',
            );
        }

        $plan->status = RatePlan::STATUS_ACTIVE;
        $plan->save();

        $this->emit(new RatePlanPublished(
            ratePlan: $plan,
            actorId: $actorId ?? 'system',
        ));

        return $plan;
    }
}
