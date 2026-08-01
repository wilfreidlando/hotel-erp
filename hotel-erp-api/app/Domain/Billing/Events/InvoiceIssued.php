<?php

declare(strict_types=1);

namespace App\Domain\Billing\Events;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when an invoice transitions from draft to issued.
 *
 * HOTFIX-CHECKLIST Sprint HF1 T3:
 *   Previously the event didn't exist (was referenced by
 *   DomainServiceProvider for the PostInvoiceAccountingEntry listener).
 *   Without this event, the accounting listener was never triggered.
 *
 * Listeners:
 *   - PostInvoiceAccountingEntry (Sprint C4)
 *   - Future: notify the guest / accounting team, print the PDF.
 */
final class InvoiceIssued extends DomainEvent
{
    public function __construct(
        public readonly Invoice $invoice,
        public readonly string $actorId,
    ) {
        parent::__construct(establishmentId: $invoice->establishment_id);
    }
}