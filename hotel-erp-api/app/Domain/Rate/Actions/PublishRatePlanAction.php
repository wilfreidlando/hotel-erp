<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Events\RatePlanPublished;
use App\Domain\Rate\Exceptions\RatePlanMissingPoliciesException;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\BaseAction;

/**
 * Chantier 16 — Outillage M1 (P1 étape 6 — un tarif ne peut pas
 * être publié sans politique d'annulation ET de garantie).
 *
 * Action pure : prend un `RatePlan` existant, vérifie la présence
 * des deux FK obligatoires (`cancellation_policy_id` et
 * `guarantee_policy_id`), et passe `is_published = true`. Émet
 * `RatePlanPublished`.
 *
 * Idempotente : un tarif déjà publié est retourné tel quel (pas de
 * nouvel événement).
 *
 * Référence : ADR-0044, processus P1 étape 6.
 */
final class PublishRatePlanAction extends BaseAction
{
    public function execute(RatePlan $plan, ?string $actorId = null): RatePlan
    {
        if ($plan->is_published) {
            return $plan;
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

        $plan->is_published = true;
        $plan->published_at = now();
        $plan->save();

        $this->emit(new RatePlanPublished(
            ratePlan: $plan,
            actorId: $actorId ?? 'system',
        ));

        return $plan;
    }
}
