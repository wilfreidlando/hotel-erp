<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

/**
 * Stock transfer inter-warehouse lifecycle.
 */
enum StockTransferStatus: string
{
    case DRAFT = 'DRAFT';
    case IN_TRANSIT = 'IN_TRANSIT';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';

    public function isTerminal(): bool
    {
        return in_array($this, [self::COMPLETED, self::CANCELLED], true);
    }
}
