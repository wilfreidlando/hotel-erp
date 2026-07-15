<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Events\RatePlanUpdated;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\BaseAction;

/**
 * Module 8 — Soft-delete a rate plan.
 *
 * The soft delete is reversible: a future UndeleteRatePlanAction
 * can `restore()` the row. The event is {@see RatePlanUpdated}
 * (not a dedicated `RatePlanDeleted`) — same event bus, the
 * listener can branch on the model's trashed state.
 */
final class DeleteRatePlanAction extends BaseAction
{
    public function execute(RatePlan $plan, string $actorId): bool
    {
        return $this->transaction(function () use ($plan, $actorId): bool {
            $deleted = $plan->delete();

            if ($deleted) {
                $this->emit(new RatePlanUpdated(
                    ratePlan: $plan->fresh(),
                    actorId: $actorId,
                    establishmentId: $plan->establishment_id,
                ));
            }

            return $deleted;
        });
    }
}
