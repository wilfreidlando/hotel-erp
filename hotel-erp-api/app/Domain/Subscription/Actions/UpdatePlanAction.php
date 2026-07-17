<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Actions\Inputs\UpdatePlanInput;
use App\Domain\Subscription\Events\PlanUpdated;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Vol.1 §Module 7 — Update a commercial plan.
 *
 * Only non-null fields in the input are written. We never wipe a
 * column on PATCH (`null` is the sentinel for "do not change").
 */
final class UpdatePlanAction extends BaseAction
{
    public function execute(UpdatePlanInput $input): Plan
    {
        return $this->transaction(function () use ($input): Plan {
            $plan = Plan::findOrFail($input->plan_id);

            $updates = array_filter([
                'name' => $input->name,
                'description' => $input->description,
                'status' => $input->status,
                'billing_period' => $input->billing_period,
                'price' => $input->price,
                'currency' => $input->currency,
                'included_notifications_per_period' => $input->included_notifications_per_period,
                'included_storage_bytes' => $input->included_storage_bytes,
                'included_users' => $input->included_users,
                'included_establishments' => $input->included_establishments,
                'overage_policy' => $input->overage_policy,
                'overage_unit_price' => $input->overage_unit_price,
                'features' => $input->features,
                'trial_days' => $input->trial_days,
            ], static fn ($v) => $v !== null);

            // `array_filter` keeps falsy non-null values (e.g. 0 trial_days
            // is a meaningful update). But it drops explicit `null` markers
            // — exactly what we want for the "do not change" semantics.

            if ($updates !== []) {
                $plan->update($updates);
            }

            $this->emit(new PlanUpdated(
                plan: $plan->fresh(),
                actorId: $input->actor_id,
                at: Carbon::now(),
            ));

            return $plan->fresh();
        });
    }
}
