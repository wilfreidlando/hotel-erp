<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

/**
 * Inventory valuation method — how the cost of goods on hand is computed.
 *
 * V1: only AVG_COST is implemented. FIFO/LIFO/STANDARD are reserved
 * enum cases for V2 (the schema supports them through stock_lot_movements).
 */
enum ValuationMethod: string
{
    case AVG_COST = 'AVG_COST';
    case FIFO = 'FIFO';
    case LIFO = 'LIFO';
    case STANDARD = 'STANDARD';
}
