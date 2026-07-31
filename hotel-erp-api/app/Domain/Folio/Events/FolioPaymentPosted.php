<?php

declare(strict_types=1);

namespace App\Domain\Folio\Events;

use App\Domain\Folio\Models\FolioPayment;
use App\Domain\Support\DomainEvent;

final class FolioPaymentPosted extends DomainEvent
{
    public function __construct(
        public FolioPayment $folioPayment,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}