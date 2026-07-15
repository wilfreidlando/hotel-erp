<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

/**
 * Bed type enum for a room.
 */
enum RoomBedType: string
{
    case SINGLE = 'SINGLE';
    case DOUBLE = 'DOUBLE';
    case TWIN = 'TWIN';
    case QUEEN = 'QUEEN';
    case KING = 'KING';
    case SUITE = 'SUITE';

    public function label(): string
    {
        return match ($this) {
            self::SINGLE => 'Single',
            self::DOUBLE => 'Double',
            self::TWIN => 'Twin',
            self::QUEEN => 'Queen',
            self::KING => 'King',
            self::SUITE => 'Suite',
        };
    }
}
