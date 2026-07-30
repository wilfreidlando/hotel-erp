<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Enums;

enum GoodsReceiptStatus: string
{
    case DRAFT = 'DRAFT';
    case RECEIVED = 'RECEIVED';
    case VALIDATED = 'VALIDATED';
    case CANCELLED = 'CANCELLED';

    public function isTerminal(): bool
    {
        return in_array($this, [self::VALIDATED, self::CANCELLED], true);
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::DRAFT => in_array($next, [self::RECEIVED, self::CANCELLED], true),
            self::RECEIVED => in_array($next, [self::VALIDATED, self::CANCELLED], true),
            self::VALIDATED, self::CANCELLED => false,
        };
    }
}
