<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

/**
 * Unit of measure for stock items.
 *
 * Used for display + conversion (e.g. CL → L for reports). Strict
 * tracking of unit is mandatory — never auto-convert on a movement.
 */
enum Unit: string
{
    case KG = 'KG';
    case G = 'G';
    case L = 'L';
    case CL = 'CL';
    case UNIT = 'UNIT';
    case BOTTLE = 'BOTTLE';
    case CASE = 'CASE';
    case HOUR = 'HOUR';
    case OTHER = 'OTHER';
}
