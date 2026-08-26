<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Exceptions;

use RuntimeException;

/**
 * Raised when a payment method requested by the caller does not exist
 * in the establishment's `payment_methods` catalogue, or is marked
 * `is_active = false`.
 *
 * The catalogue (M6) is the single source of truth for what payment
 * methods a given establishment accepts — the caller cannot hardcode
 * or pass a method that has not been configured by the operator.
 * See D-080 §"Méthodes de paiement" and ADR-0062 §3.
 */
final class InactivePaymentMethodException extends RuntimeException
{
    public static function forMethod(string $code, string $establishmentId): self
    {
        return new self(
            "Payment method '{$code}' is not configured or inactive for establishment {$establishmentId}."
        );
    }
}
