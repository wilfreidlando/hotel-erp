<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when an establishment subscribes to a plan (first time
 * or re-subscribe after cancellation).
 */
final class SubscriptionStarted extends DomainEvent
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly Plan $plan,
        public readonly bool $isTrial,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
