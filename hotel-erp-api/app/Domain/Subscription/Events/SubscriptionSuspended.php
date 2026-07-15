<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a subscription is suspended (typically for non-
 * payment). The customer loses write access but keeps read access
 * during the grace period (Vol.1 §Module 7 Règle de gestion).
 */
final class SubscriptionSuspended extends DomainEvent
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly string $reason,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
