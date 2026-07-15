<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a suspended subscription is reactivated (payment
 * received, manual override by SaaS super admin, etc.).
 */
final class SubscriptionReactivated extends DomainEvent
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
