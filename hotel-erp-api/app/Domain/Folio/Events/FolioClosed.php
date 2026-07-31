<?php

declare(strict_types=1);

namespace App\Domain\Folio\Events;

use App\Domain\Folio\Models\Folio;
use App\Domain\Support\DomainEvent;

final class FolioClosed extends DomainEvent
{
    public function __construct(
        public Folio $folio,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}