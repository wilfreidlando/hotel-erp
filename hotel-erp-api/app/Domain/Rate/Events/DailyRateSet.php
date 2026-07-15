<?php

declare(strict_types=1);

namespace App\Domain\Rate\Events;

use App\Domain\Rate\Models\DailyRate;
use App\Domain\Support\DomainEvent;

/**
 * Module 8 — Emitted after a daily-rate override has been set
 * (or updated, since the Action upserts).
 *
 * Listeners (typical, all queued):
 *   - Audit log entry.
 *   - Revenue-management cache invalidation for the affected date.
 *   - Channel-manager push for the affected date.
 */
final class DailyRateSet extends DomainEvent
{
    public function __construct(
        public readonly DailyRate $dailyRate,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId !== '' ? $establishmentId : $dailyRate->establishment_id);
    }
}
