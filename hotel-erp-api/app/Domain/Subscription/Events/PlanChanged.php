<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a subscription plan is changed.
 *
 * Vol.1 §Module 7 Règle de gestion:
 *   "Un changement de forfait à la hausse s'applique immédiatement
 *    avec proratisation ; un changement à la baisse ne s'applique
 *    qu'à la prochaine échéance de facturation."
 */
final class PlanChanged extends DomainEvent
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly Plan $previousPlan,
        public readonly Plan $newPlan,
        public readonly bool $isUpgrade,
        public readonly bool $isImmediate,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
