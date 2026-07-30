<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

/**
 * Stock item categories — what kind of physical good an item is.
 *
 * Used for accounting class (food cost vs consumables vs maintenance
 * parts) and for default warehouse routing.
 */
enum StockItemKind: string
{
    case FOOD = 'FOOD';
    case BEVERAGE = 'BEVERAGE';
    case CONSUMABLE = 'CONSUMABLE';
    case SPARE_PART = 'SPARE_PART';
    case LINEN = 'LINEN';
    case OTHER = 'OTHER';
}
