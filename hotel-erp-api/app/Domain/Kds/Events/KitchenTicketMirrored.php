<?php

declare(strict_types=1);

namespace App\Domain\Kds\Events;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Support\DomainEvent;

/**
 * Fired when room-service lines have been mirrored onto the KDS shadow
 * sale (PR #3.2). Listeners can use this to broadcast a Reverb event
 * to the kitchen display screen — typically filtered by the cook's
 * station.
 */
final readonly class KitchenTicketMirrored extends DomainEvent
{
    public function __construct(
        public PosSale $sale,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}
