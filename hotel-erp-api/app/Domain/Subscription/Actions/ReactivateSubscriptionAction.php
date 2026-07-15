<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Events\SubscriptionReactivated;
use App\Domain\Subscription\Exceptions\InvalidSubscriptionTransitionException;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;

/**
 * Reactivates a previously suspended subscription (e.g. after the
 * customer pays an overdue invoice).
 *
 * The subscription returns to its previous plan, the suspension
 * reason is cleared, and the current period is preserved (no
 * extension is granted).
 */
final class ReactivateSubscriptionAction extends BaseAction
{
    public function execute(string $subscriptionId, string $actorId): Subscription
    {
        return $this->transaction(function () use ($subscriptionId, $actorId): Subscription {
            $subscription = Subscription::findOrFail($subscriptionId);

            if ($subscription->status !== Subscription::STATUS_SUSPENDED) {
                throw new InvalidSubscriptionTransitionException(
                    "Cannot reactivate a subscription in status {$subscription->status}."
                );
            }

            $subscription->status = Subscription::STATUS_ACTIVE;
            $subscription->suspended_at = null;
            $subscription->suspension_reason = null;
            $subscription->save();

            $this->emit(new SubscriptionReactivated(
                subscription: $subscription,
                actorId: $actorId,
            ));

            return $subscription;
        });
    }
}
