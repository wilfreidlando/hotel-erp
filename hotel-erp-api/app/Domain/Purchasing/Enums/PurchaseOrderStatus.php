<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Enums;

/**
 * Purchase order lifecycle.
 */
enum PurchaseOrderStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING_APPROVAL = 'PENDING_APPROVAL';
    case APPROVED = 'APPROVED';
    case SENT = 'SENT';
    case PARTIALLY_RECEIVED = 'PARTIALLY_RECEIVED';
    case FULLY_RECEIVED = 'FULLY_RECEIVED';
    case INVOICED = 'INVOICED';
    case CLOSED = 'CLOSED';
    case CANCELLED = 'CANCELLED';

    public function isTerminal(): bool
    {
        return in_array($this, [self::CLOSED, self::CANCELLED], true);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::DRAFT => in_array($next, [self::PENDING_APPROVAL, self::CANCELLED], true),
            self::PENDING_APPROVAL => in_array($next, [self::APPROVED, self::CANCELLED], true),
            self::APPROVED => in_array($next, [self::SENT, self::CANCELLED], true),
            self::SENT => in_array($next, [self::PARTIALLY_RECEIVED, self::FULLY_RECEIVED, self::CANCELLED], true),
            self::PARTIALLY_RECEIVED => in_array($next, [self::FULLY_RECEIVED, self::INVOICED, self::CANCELLED], true),
            self::FULLY_RECEIVED => in_array($next, [self::INVOICED, self::CLOSED], true),
            self::INVOICED => in_array($next, [self::CLOSED], true),
            self::CLOSED, self::CANCELLED => false,
        };
    }
}
