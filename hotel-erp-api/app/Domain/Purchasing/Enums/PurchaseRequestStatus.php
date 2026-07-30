<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Enums;

/**
 * Purchase request lifecycle.
 */
enum PurchaseRequestStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING_APPROVAL = 'PENDING_APPROVAL';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case CONVERTED = 'CONVERTED';
    case CANCELLED = 'CANCELLED';

    public function isTerminal(): bool
    {
        return in_array($this, [self::CONVERTED, self::REJECTED, self::CANCELLED], true);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::DRAFT => in_array($next, [self::PENDING_APPROVAL, self::CANCELLED], true),
            self::PENDING_APPROVAL => in_array($next, [self::APPROVED, self::REJECTED, self::CANCELLED], true),
            self::APPROVED => in_array($next, [self::CONVERTED, self::CANCELLED], true),
            self::REJECTED, self::CONVERTED, self::CANCELLED => false,
        };
    }
}
