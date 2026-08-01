<?php

declare(strict_types=1);

namespace App\Domain\Billing\Events;

use App\Domain\Billing\Models\Payment;
use App\Domain\Support\DomainEvent;

/**
 * Emitted when a payment is refunded.
 *
 * HOTFIX-CHECKLIST Sprint HF1 T3:
 *   Previously the refund flow modified the original payment row
 *   (destructive — see BillingController::refundPayment). The new
 *   pattern: keep the original Payment as captured, emit this event
 *   with the refunded payment. Listeners (accounting, audit) create
 *   the compensating negative ledger entry.
 */
final class PaymentRefunded extends DomainEvent
{
    public function __construct(
        public readonly Payment $refundedPayment,
        public readonly string $reason,
        public readonly string $actorId,
    ) {
        parent::__construct(establishmentId: $refundedPayment->establishment_id);
    }
}