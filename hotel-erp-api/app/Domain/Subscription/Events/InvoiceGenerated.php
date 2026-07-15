<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Events;

use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a recurring SaaS invoice is generated for a
 * subscription period.
 *
 * Vol.1 §Module 7:
 *   "En fin de période, une facture d'abonnement SaaS est générée
 *    automatiquement et transmise au client."
 */
final class InvoiceGenerated extends DomainEvent
{
    public function __construct(
        public readonly Subscription $subscription,
        public readonly SubscriptionInvoice $invoice,
        string $establishmentId = '',
    ) {
        parent::__construct($establishmentId);
    }
}
