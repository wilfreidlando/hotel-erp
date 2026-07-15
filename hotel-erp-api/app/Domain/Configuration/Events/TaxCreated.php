<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Events;

use App\Domain\Configuration\Models\Tax;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a tax is created or materially changed.
 *
 * Listeners (typical, all queued):
 *   - Recompute folio totals
 *   - Invalidate rate cache
 *   - Audit log (via AuditTrailObserver)
 */
final class TaxCreated extends DomainEvent
{
    public function __construct(
        public readonly Tax $tax,
        public readonly string $actorId,
    ) {
        parent::__construct($tax->establishment_id);
    }
}
