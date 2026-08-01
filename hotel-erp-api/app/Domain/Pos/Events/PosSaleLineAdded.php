<?php

declare(strict_types=1);

namespace App\Domain\Pos\Events;

use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Support\DomainEvent;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T1:
 *   Was declared `implements DomainEvent` — DomainEvent is an abstract
 *   class, not an interface, so the file failed to load. Changed to
 *   `extends DomainEvent` and added proper establishmentId forwarding.
 */
final class PosSaleLineAdded extends DomainEvent
{
    public function __construct(
        public readonly PosSaleLine $line,
        public readonly string $saleId,
        public readonly string $establishmentId,
    ) {
        parent::__construct(establishmentId: $establishmentId);
    }
}