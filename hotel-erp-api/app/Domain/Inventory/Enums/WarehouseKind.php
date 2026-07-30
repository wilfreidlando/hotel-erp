<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

/**
 * Warehouse physical kind — drives the BAR ↔ KITCHEN segregation rule.
 *
 * ADR-0027: a PosSaleLine with station="BAR" must always decrement a
 * warehouse with kind=BAR. Cross-kind movements are forbidden.
 */
enum WarehouseKind: string
{
    case KITCHEN = 'KITCHEN';
    case BAR = 'BAR';
    case PASTRY = 'PASTRY';
    case ECONOMAT = 'ECONOMAT';
    case TECHNIQUE = 'TECHNIQUE';
    case MINIBAR_STOCK = 'MINIBAR_STOCK';
    case OTHER = 'OTHER';

    /**
     * Map a POS station code to its warehouse kind.
     *
     * ADR-0029 §3 — single source of truth for the station → warehouse
     * resolution used during POS/Minibar/Maintenance stock decrement.
     */
    public static function fromStation(string $station): self
    {
        return match (strtoupper($station)) {
            'BAR', 'BARISTA' => self::BAR,
            'KITCHEN', 'COLD_KITCHEN', 'HOT_KITCHEN' => self::KITCHEN,
            'PASTRY' => self::PASTRY,
            default => self::OTHER,
        };
    }
}
