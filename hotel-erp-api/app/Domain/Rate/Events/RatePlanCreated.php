<?php

declare(strict_types=1);

namespace App\Domain\Rate\Events;

use App\Domain\Rate\Models\RatePlan;
use App\Domain\Support\DomainEvent;

/**
 * Module 8 — Emitted after a new rate plan has been persisted.
 *
 * Listeners (typical, all queued):
 *   - Audit log entry.
 *   - Revenue-management cache invalidation.
 *   - Channel-manager sync (push the new plan to Booking.com,
 *     Expedia, the GDS, etc.).
 *   - Notification to the revenue manager.
 */
final class RatePlanCreated extends DomainEvent
{
    public function __construct(
        public readonly RatePlan $ratePlan,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId !== '' ? $establishmentId : $ratePlan->establishment_id);
    }
}
