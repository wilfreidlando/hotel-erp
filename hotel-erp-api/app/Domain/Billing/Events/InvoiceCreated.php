<?php

declare(strict_types=1);

namespace App\Domain\Billing\Events;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Support\DomainEvent;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T3:
 *   Event was referenced (CreateInvoiceAction imported it) but the file
 *   didn't exist. Without this event, listeners could not react to
 *   invoice creation (e.g. accounting auto-post, audit, notifications).
 */
final class InvoiceCreated extends DomainEvent
{
    public function __construct(
        public readonly Invoice $invoice,
    ) {
        parent::__construct(establishmentId: $invoice->establishment_id);
    }
}