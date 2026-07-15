<?php

declare(strict_types=1);

namespace App\Domain\Rate\Events;

use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\DomainEvent;

/**
 * Module 8 — Emitted after a rate plan has been updated.
 *
 * Listeners (typical, all queued):
 *   - Audit log entry.
 *   - Revenue-management cache invalidation.
 *   - Channel-manager sync.
 *   - Re-quote of any open reservations that touched this plan.
 */
final class RatePlanUpdated extends DomainEvent
{
    public function __construct(
        public readonly RatePlan $ratePlan,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId !== '' ? $establishmentId : $ratePlan->establishment_id);
    }
}
