<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Events\SubscriptionCancelled;
use App\Domain\Subscription\Exceptions\InvalidSubscriptionTransitionException;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Cancels a subscription by the customer (or by the SaaS super
 * admin on behalf of the customer).
 *
 * Cancellation is terminal: the customer loses access at the
 * end of the current period (no proration refund is granted —
 * this is configurable per contract).
 */
final class CancelSubscriptionAction extends BaseAction
{
    public function execute(string $subscriptionId, ?string $reason, string $actorId): Subscription
    {
        return $this->transaction(function () use ($subscriptionId, $reason, $actorId): Subscription {
            $subscription = Subscription::findOrFail($subscriptionId);

            if ($subscription->status === Subscription::STATUS_CANCELLED) {
                return $subscription;
            }

            if ($subscription->status === Subscription::STATUS_SUSPENDED) {
                throw new InvalidSubscriptionTransitionException(
                    'A suspended subscription must be reactivated before it can be cancelled.'
                );
            }

            $subscription->status = Subscription::STATUS_CANCELLED;
            $subscription->cancelled_at = Carbon::now();
            $subscription->pending_plan_id = null;
            $subscription->pending_change_at = null;
            $subscription->save();

            $this->emit(new SubscriptionCancelled(
                subscription: $subscription,
                reason: $reason,
                actorId: $actorId,
            ));

            return $subscription;
        });
    }
}
