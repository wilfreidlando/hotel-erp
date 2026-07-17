<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Models\Plan;
use App\Domain\Support\BaseAction;

/**
 * Vol.1 §Module 7 — Soft-delete a plan.
 *
 * Refuses if any active (non-terminal) subscription still references
 * the plan — we don't want to break live customers by archiving a
 * plan they're paying for.
 */
final class DeletePlanAction extends BaseAction
{
    public function execute(string $planId, string $actorId): void
    {
        $this->transaction(function () use ($planId, $actorId): void {
            $plan = Plan::findOrFail($planId);

            $liveSubscriptions = $plan->subscriptions()
                ->whereIn('status', ['trial', 'active', 'past_due'])
                ->count();

            if ($liveSubscriptions > 0) {
                throw new \DomainException(
                    "Impossible de supprimer le plan — {$liveSubscriptions} abonnement(s) actif(s) le référencent encore."
                );
            }

            $plan->delete();
        });
    }
}
