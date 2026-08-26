<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

/**
 * Stock movement types — single source of truth for the journal.
 *
 * Each movement is signed (positive = IN, negative = OUT). The
 * source_type column carries the polymorphic origin (pos_sale,
 * minibar_consumption, etc.).
 */
enum StockMovementType: string
{
    case PURCHASE_RECEIPT = 'PURCHASE_RECEIPT';           // IN  (+) from supplier
    case SALE_CONSUMPTION = 'SALE_CONSUMPTION';           // OUT (-) from POS settle
    case MINIBAR_CONSUMPTION = 'MINIBAR_CONSUMPTION';     // OUT (-) from minibar
    case MAINTENANCE_CONSUMPTION = 'MAINTENANCE_CONSUMPTION'; // OUT (-) from maintenance
    case HOUSEKEEPING_CONSUMPTION = 'HOUSEKEEPING_CONSUMPTION'; // OUT (-) from housekeeping supplies
    case ROOM_SERVICE_CONSUMPTION = 'ROOM_SERVICE_CONSUMPTION'; // OUT (-) from room service
    case MINIBAR_REPLENISHMENT = 'MINIBAR_REPLENISHMENT'; // IN  (+) housekeeping restock
    case TRANSFER_OUT = 'TRANSFER_OUT';                   // OUT (-) from source warehouse
    case TRANSFER_IN = 'TRANSFER_IN';                     // IN  (+) to target warehouse
    case INVENTORY_ADJUSTMENT = 'INVENTORY_ADJUSTMENT';   // signed (can be + or -)
    case WASTAGE = 'WASTAGE';                             // OUT (-) food waste / breakage
    case RETURN_TO_SUPPLIER = 'RETURN_TO_SUPPLIER';       // OUT (-) retour fournisseur
    case OPENING_BALANCE = 'OPENING_BALANCE';             // signed initial setup

    public function isInbound(): bool
    {
        return match ($this) {
            self::PURCHASE_RECEIPT,
            self::TRANSFER_IN,
            self::MINIBAR_REPLENISHMENT,
            self::OPENING_BALANCE => true,
            self::INVENTORY_ADJUSTMENT => false, // depends on sign
            default => false,
        };
    }
}
