<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Events;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when an establishment transitions from DRAFT/PAUSED/ARCHIVED
 * to ACTIVE. Listeners (typical):
 *   - Trigger the first scheduled jobs (revenue stats, etc.)
 *   - Notify the group admin
 *   - Audit log entry
 */
final class EstablishmentActivated extends DomainEvent
{
    public function __construct(
        public readonly Establishment $establishment,
        public readonly string $previousStatus,
        public readonly string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
