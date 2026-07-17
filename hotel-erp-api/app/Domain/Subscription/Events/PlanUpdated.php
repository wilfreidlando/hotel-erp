<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Plan;
use App\Domain\Support\DomainEvent;

/**
 * Vol.1 §Module 7 — PlanUpdated (audit-friendly).
 */
final class PlanUpdated extends DomainEvent
{
    public function __construct(
        public readonly Plan $plan,
        public readonly string $actorId,
        public readonly \DateTimeInterface $at,
    ) {
        // Plans are platform-level (no tenant context). We pass the
        // actor's email hash as establishment_id to keep the
        // audit_log shape uniform; a real tenant scoping is meaningless
        // here.
        parent::__construct((string) $actorId);
    }
}
