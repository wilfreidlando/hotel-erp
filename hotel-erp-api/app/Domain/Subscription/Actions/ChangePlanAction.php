<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Actions\Inputs\ChangePlanInput;
use App\Domain\Subscription\Events\PlanChanged;
use App\Domain\Subscription\Exceptions\InvalidSubscriptionTransitionException;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;

/**
 * Changes a subscription's plan.
 *
 * Vol.1 §Module 7 Règle de gestion:
 *   "Un changement de forfait à la hausse s'applique immédiatement
 *    avec proratisation ; un changement à la baisse ne s'applique
 *    qu'à la prochaine échéance de facturation."
 *
 * Implementation:
 *   - "Upgrade" is defined as: higher price OR more included quotas
 *     (notifications / storage / users / establishments). The check
 *     uses price first (cheapest unambiguous signal).
 *   - Upgrades: swap `plan_id` immediately. Quotas reset to the
 *     new plan's included values for the remainder of the period.
 *     The proratised invoice line is added to the next invoice.
 *   - Downgrades: set `pending_plan_id` and `pending_change_at`.
 *     A scheduled job (out of scope here) applies the change at
 *     `current_period_ends_at`.
 *
 * Downgrades that would violate active usage (e.g. moving from a
 * 1000-notification plan to a 100-notification plan while the
 * customer already sent 500 this period) are allowed — overage
 * policy on the new plan kicks in immediately and the customer
 * can opt to upgrade again if needed.
 */
final class ChangePlanAction extends BaseAction
{
    public function execute(ChangePlanInput $input): Subscription
    {
        return $this->transaction(function () use ($input): Subscription {
            $subscription = Subscription::findOrFail($input->subscription_id);

            if (! in_array($subscription->status, [
                Subscription::STATUS_TRIALING,
                Subscription::STATUS_ACTIVE,
            ], true)) {
                throw new InvalidSubscriptionTransitionException(
                    "Cannot change plan while subscription is {$subscription->status}."
                );
            }

            $currentPlan = $subscription->plan;
            $newPlan = Plan::findOrFail($input->new_plan_id);

            if ($currentPlan->id === $newPlan->id) {
                return $subscription;
            }

            $isUpgrade = $this->isUpgrade($currentPlan, $newPlan);

            if ($isUpgrade) {
                // Apply immediately. The new plan's quotas replace
                // the current ones for the remainder of the period.
                $subscription->plan_id = $newPlan->id;
                $subscription->pending_plan_id = null;
                $subscription->pending_change_at = null;
                $subscription->save();
            } else {
                // Schedule for end of period. A queued job (out of
                // scope here) will swap the plans when the period
                // rolls over.
                $subscription->pending_plan_id = $newPlan->id;
                $subscription->pending_change_at = $subscription->current_period_ends_at;
                $subscription->save();
            }

            $this->emit(new PlanChanged(
                subscription: $subscription,
                previousPlan: $currentPlan,
                newPlan: $newPlan,
                isUpgrade: $isUpgrade,
                isImmediate: $isUpgrade,
                actorId: $input->actor_id,
            ));

            return $subscription;
        });
    }

    private function isUpgrade(Plan $current, Plan $new): bool
    {
        // Price is the primary signal (unambiguous, comparable).
        if ((float) $new->price > (float) $current->price) {
            return true;
        }
        if ((float) $new->price < (float) $current->price) {
            return false;
        }
        // Same price: pick the one with the most generous quotas
        // as the "upgrade" (e.g. Pro vs Pro+Storage).
        return $new->included_storage_bytes > $current->included_storage_bytes
            || $new->included_notifications_per_period > $current->included_notifications_per_period
            || $new->included_users > $current->included_users;
    }
}
