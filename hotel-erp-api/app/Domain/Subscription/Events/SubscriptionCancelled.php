<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a subscription is cancelled by the customer.
 *
 * After cancellation, the data is preserved for the regulatory
 * retention period but the customer can no longer access the
 * platform.
 */
final class SubscriptionCancelled extends DomainEvent
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly ?string $reason,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
