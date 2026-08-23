<?php

declare(strict_types=1);

namespace App\Listeners\Accounting;

use App\Domain\Accounting\Actions\GenerateSupplierPaymentAccountingAction;
use App\Domain\Purchasing\Events\SupplierInvoicePaid;

/**
 * M32/M33-13 — SupplierInvoicePaid → double-entry posting (401/512).
 *
 * Chantier 10 (23 août 2026). Idempotent because
 * {@see GenerateSupplierPaymentAccountingAction} checks for an
 * existing entry before inserting.
 *
 * NOT queued, deliberately — voir le docblock de
 * {@see \App\Listeners\Accounting\PostInvoiceAccountingEntry}, même
 * découverte (aucun worker de ce dépôt n'écoute la queue
 * `accounting`) et même correctif, appliqué directement ici avant
 * même que cette classe ait jamais tourné en `ShouldQueue`.
 */
final class PostSupplierInvoicePaymentAccountingEntry
{
    public function __construct(
        private readonly GenerateSupplierPaymentAccountingAction $action,
    ) {}

    public function handle(SupplierInvoicePaid $event): void
    {
        $this->action->execute($event);
    }
}
