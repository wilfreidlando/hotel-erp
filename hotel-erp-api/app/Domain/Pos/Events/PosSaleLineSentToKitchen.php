<?php

declare(strict_types=1);

namespace App\Domain\Pos\Events;

use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Support\DomainEvent;

final class PosSaleLineSentToKitchen extends DomainEvent
{
    public function __construct(
        public PosSaleLine $line,
        public string $saleId,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}
