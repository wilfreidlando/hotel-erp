<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions;

use App\Domain\Subscription\Events\SubscriptionSuspended;
use App\Domain\Subscription\Exceptions\InvalidSubscriptionTransitionException;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Suspends a subscription (typically for non-payment).
 *
 * Vol.1 §Module 7 Règle de gestion:
 *   "Un établissement dont l'abonnement est suspendu conserve
 *    l'intégralité de ses données pendant la période de grâce
 *    contractuelle, mais perd l'accès fonctionnel à la plateforme."
 *
 * The data is preserved (no soft delete). The customer keeps
 * READ access during the grace period. Write access is blocked
 * (enforced by EnsureSubscriptionActive middleware).
 */
final class SuspendSubscriptionAction extends BaseAction
{
    public function execute(string $subscriptionId, string $reason, string $actorId): Subscription
    {
        return $this->transaction(function () use ($subscriptionId, $reason, $actorId): Subscription {
            $subscription = Subscription::findOrFail($subscriptionId);

            if (! in_array($subscription->status, [
                Subscription::STATUS_TRIALING,
                Subscription::STATUS_ACTIVE,
            ], true)) {
                throw new InvalidSubscriptionTransitionException(
                    "Cannot suspend a subscription in status {$subscription->status}."
                );
            }

            $subscription->status = Subscription::STATUS_SUSPENDED;
            $subscription->suspended_at = Carbon::now();
            $subscription->suspension_reason = $reason;
            $subscription->save();

            $this->emit(new SubscriptionSuspended(
                subscription: $subscription,
                reason: $reason,
                actorId: $actorId,
            ));

            return $subscription;
        });
    }
}
