<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Events;

use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Support\DomainEvent;

final class SupplierInvoiceCreated extends DomainEvent
{
    public function __construct(
        public readonly SupplierInvoice $invoice,
        public readonly string $actorUserId,
    ) {
        parent::__construct($invoice->establishment_id);
    }
}
