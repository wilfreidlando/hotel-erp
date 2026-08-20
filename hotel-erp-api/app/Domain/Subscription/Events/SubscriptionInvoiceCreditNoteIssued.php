<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Domain\Subscription\Models\SubscriptionInvoiceCreditNote;
use App\Domain\Support\DomainEvent;

/**
 * Émis quand un avoir corrige une facture SaaS émise (règle argent
 * du dépôt — jamais de suppression ni modification directe).
 */
final class SubscriptionInvoiceCreditNoteIssued extends DomainEvent
{
    public function __construct(
        public readonly SubscriptionInvoice $invoice,
        public readonly SubscriptionInvoiceCreditNote $creditNote,
        public readonly ?string $actorId,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
