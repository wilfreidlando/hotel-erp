<?php

declare(strict_types=1);

namespace App\Domain\Folio\Events;

use App\Domain\Folio\Models\FolioCharge;
use App\Domain\Support\DomainEvent;

final class FolioChargePosted extends DomainEvent
{
    public function __construct(
        public FolioCharge $charge,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}