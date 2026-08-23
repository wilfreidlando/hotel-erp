<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Events;

use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Support\DomainEvent;

/**
 * M33-13 : « Le règlement génère une écriture comptable. »
 *
 * Chantier 10 (23 août 2026) — nouveau. `PaySupplierInvoiceAction`
 * n'émettait jusqu'ici aucun événement (contrairement au reste du
 * domaine Achats), donc rien ne pouvait déclencher le déversement
 * comptable du règlement.
 */
final class SupplierInvoicePaid extends DomainEvent
{
    public function __construct(
        public readonly SupplierInvoice $invoice,
        public readonly string $actorUserId,
    ) {
        parent::__construct($invoice->establishment_id);
    }
}
