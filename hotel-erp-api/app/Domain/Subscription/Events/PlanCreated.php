<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Plan;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a SaaS super admin creates a new plan in the catalog.
 */
final class PlanCreated extends DomainEvent
{
    public function __construct(
        public readonly Plan $plan,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
