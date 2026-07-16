<?php

declare(strict_types=1);

namespace App\Domain\Pos\Events;

use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Support\DomainEvent;

final readonly class PosSaleLineSentToKitchen implements DomainEvent
{
    public function __construct(
        public PosSaleLine $line,
        public string $saleId,
    ) {}
}
