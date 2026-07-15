<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Actions\Inputs\CreatePlanInput;
use App\Domain\Subscription\Events\PlanCreated;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Support\BaseAction;

/**
 * Creates a new SaaS plan in the catalog.
 *
 * Vol.1 §Module 7:
 *   "Le Super Admin SaaS crée une offre commerciale avec ses
 *    modules inclus et ses quotas associés."
 */
final class CreatePlanAction extends BaseAction
{
    public function execute(CreatePlanInput $input): Plan
    {
        return $this->transaction(function () use ($input): Plan {
            $plan = Plan::create([
                'code' => $input->code,
                'name' => $input->name,
                'description' => $input->description,
                'status' => Plan::STATUS_ACTIVE,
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
            ]);

            $this->emit(new PlanCreated(
                plan: $plan,
                actorId: $input->actor_id,
            ));

            return $plan;
        });
    }
}
