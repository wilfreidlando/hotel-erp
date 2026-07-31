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
}