<?php

declare(strict_types=1);

namespace App\Domain\Settlement\ValueObjects;

/**
 * The originating module of a settlement.
 *
 * Each source produces its own settled event — POS settles emit
 * `PosSaleSettled` (still emitted from the legacy `PosSaleSettled`
 * event class for backwards compatibility until listeners migrate),
 * Room Service emits `RoomServiceOrderSettled`, Minibar emits
 * `MinibarConsumptionSettled`. The Inventory listener
 * (`DecrementStockFrom*Listener`) and the folio listener
 * (`PostServiceOrderToFolioListener`) switch on this enum.
 */
enum SettlementSource: string
{
    case POS_SALE = 'pos_sale';
    case ROOM_SERVICE = 'room_service';
    case MINIBAR = 'minibar';
}
