<?php

declare(strict_types=1);

namespace App\Listeners\Accounting;

use App\Domain\Accounting\Actions\GenerateInvoiceAccountingAction;
use App\Domain\Billing\Events\InvoiceIssued;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * M32 — InvoiceIssued → double-entry posting (411/706 + 4457).
 *
 * Sprint C4.3 — auto-posting from the billing module. Idempotent
 * because {@see GenerateInvoiceAccountingAction} checks for an
 * existing entry before inserting.
 */
final class PostInvoiceAccountingEntry implements ShouldQueue
{
    public string $queue = 'accounting';

    public function __construct(
        private readonly GenerateInvoiceAccountingAction $action,
    ) {}

    public function handle(InvoiceIssued $event): void
    {
        $this->action->execute($event);
    }
}