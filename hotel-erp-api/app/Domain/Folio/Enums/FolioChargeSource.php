<?php

declare(strict_types=1);

namespace App\Domain\Folio\Enums;

/**
 * Source of a folio charge — drives both accounting category and the
 * reverse-POST action on the source document.
 */
enum FolioChargeSource: string
{
    case ROOM_CHARGE = 'ROOM_CHARGE';
    case POS = 'POS';
    case SPA = 'SPA';
    case MINIBAR = 'MINIBAR';
    case ROOM_SERVICE = 'ROOM_SERVICE';
    case PARKING = 'PARKING';
    case LAUNDRY = 'LAUNDRY';
    case MANUAL = 'MANUAL';
    case TAX = 'TAX';
    case OTHER = 'OTHER';

    /**
     * Chantier 4 — M30-É1/X1 : source unique de vérité pour la
     * ventilation d'une charge vers un des trois scopes de facture
     * (ACCOMMODATION/F_B/EXTRAS/GLOBAL), reprise par
     * `CreateInvoiceAction::resolveLines()` et
     * `SplitFolioByServiceAction::bucketByService()` — un seul
     * endroit décide, jamais deux mappings dupliqués et susceptibles
     * de diverger.
     */
    public function invoiceScope(): string
    {
        return match ($this) {
            self::ROOM_CHARGE, self::TAX => 'ACCOMMODATION',
            self::POS, self::ROOM_SERVICE => 'F_B',
            self::MINIBAR, self::SPA, self::LAUNDRY, self::PARKING => 'EXTRAS',
            self::MANUAL, self::OTHER => 'GLOBAL',
        };
    }
}