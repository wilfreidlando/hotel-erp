<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions;

use App\Domain\Rate\Actions\Inputs\AttachRoomCategoriesInput;
use App\Domain\Rate\Events\RatePlanUpdated;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Support\BaseAction;

/**
 * Module 8 — Sync the room-category pivot of a rate plan.
 *
 * This Action fully replaces the pivot (`sync` semantics) rather
 * than incrementally attaching: the caller sends the desired
 * end-state and the Action reconciles the rows.
 *
 * `establishment_id` is stamped on every new pivot row from the
 * parent plan — the same value across the row set keeps the RLS
 * policy happy and the audit trail clean.
 */
final class AttachRoomCategoriesAction extends BaseAction
{
    public function execute(RatePlan $plan, AttachRoomCategoriesInput $input): RatePlan
    {
        // Verify all IDs exist and belong to this establishment.
        $validIds = RoomCategory::query()
            ->whereIn('id', $input->room_category_ids)
            ->pluck('id')
            ->all();

        $missing = array_values(array_diff($input->room_category_ids, $validIds));
        if (count($missing) > 0) {
            throw new \DomainException(sprintf(
                "Unknown or cross-tenant room_category_ids: %s",
                implode(', ', $missing)
            ));
        }

        return $this->transaction(function () use ($plan, $input): RatePlan {
            // `syncWithPivotValues()` stamps `establishment_id` on
            // every pivot row, matching the pattern used by
            // AttachEquipmentAction. The RLS policy on
            // `rate_plan_room_categories` then enforces tenant
            // isolation at the DB layer.
            $plan->roomCategories()->syncWithPivotValues(
                $input->room_category_ids,
                ['establishment_id' => $plan->establishment_id]
            );

            $this->emit(new RatePlanUpdated(
                ratePlan: $plan->fresh(['roomCategories']),
                actorId: $input->actor_id,
                establishmentId: $plan->establishment_id,
            ));

            return $plan->fresh(['roomCategories']);
        });
    }
}
