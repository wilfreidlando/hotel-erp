<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Enums;

/**
 * Supplier invoice lifecycle.
 *
 * PENDING_MATCH → DISPUTED → APPROVED → PAID
 *              → THREE_WAY_MATCHED → APPROVED → PAID
 *              → TWO_WAY_MATCHED → APPROVED → PAID
 *              → CANCELLED (any state before PAID)
 */
enum SupplierInvoiceStatus: string
{
    case PENDING_MATCH = 'PENDING_MATCH';
    case THREE_WAY_MATCHED = 'THREE_WAY_MATCHED';
    case TWO_WAY_MATCHED = 'TWO_WAY_MATCHED';
    case DISPUTED = 'DISPUTED';
    case APPROVED = 'APPROVED';
    case PAID = 'PAID';
    case CANCELLED = 'CANCELLED';

    public function isTerminal(): bool
    {
        return in_array($this, [self::PAID, self::CANCELLED], true);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::PENDING_MATCH => in_array($next, [self::THREE_WAY_MATCHED, self::TWO_WAY_MATCHED, self::DISPUTED, self::CANCELLED], true),
            self::THREE_WAY_MATCHED, self::TWO_WAY_MATCHED => in_array($next, [self::APPROVED, self::DISPUTED, self::CANCELLED], true),
            self::DISPUTED => in_array($next, [self::APPROVED, self::CANCELLED], true),
            self::APPROVED => in_array($next, [self::PAID, self::CANCELLED], true),
            self::PAID, self::CANCELLED => false,
        };
    }
}
