<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use RuntimeException;

/**
 * Chantier 30 (25 août 2026) — M6-É1/RefundPolicy : seul un paiement
 * effectivement encaissé (`STATUS_CAPTURED`) peut être remboursé —
 * jamais un paiement en attente, déjà remboursé, ou annulé.
 */
final class PaymentNotRefundableException extends RuntimeException
{
    public function __construct(public readonly string $paymentId, public readonly string $status)
    {
        parent::__construct(sprintf(
            "Payment '%s' has status '%s' — only a captured payment can be refunded.",
            $paymentId,
            $status,
        ));
    }
}
