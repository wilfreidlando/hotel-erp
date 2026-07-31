<?php

declare(strict_types=1);

namespace App\Domain\Billing\Events;

use App\Domain\Billing\Models\Payment;
use App\Domain\Support\DomainEvent;

/**
 * Domain event emitted when a {@see Payment} is recorded in the ledger.
 *
 * Listeners (Sprint 4+):
 *  - Increment the linked invoice's `paid_amount` (already done inline
 *    by {@see \App\Domain\Billing\Actions\RecordPaymentAction}).
 *  - Push a Reverb broadcast to the back-office dashboard (`payment:recorded`).
 *  - Trigger any post-payment workflows (e.g. send the receipt email).
 *
 * ADR-0019 / ADR-0022 — the payment reference is logged but the
 * card token is NEVER logged (PII).
 */
final class PaymentRecorded extends DomainEvent
{
    public function __construct(
        public Payment $payment,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}