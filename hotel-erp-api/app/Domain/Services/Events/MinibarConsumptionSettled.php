<?php

declare(strict_types=1);

namespace App\Domain\Services\Events;

use App\Domain\Services\Models\MinibarConsumption;
use App\Domain\Support\DomainEvent;

/**
 * Fired when a Minibar consumption has been declared and the related
 * payment has been recorded. Triggers the stock decrement listener
 * (already wired in Chantier 9 for `MinibarConsumptionDeclared`).
 *
 * The existing `MinibarConsumptionDeclared` event is preserved for
 * backwards compatibility with the Inventory listener — the new
 * `MinibarConsumptionSettled` event is the canonical signal that
 * money has moved and stock must be removed.
 */
final readonly class MinibarConsumptionSettled extends DomainEvent
{
    public function __construct(
        public MinibarConsumption $consumption,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}
