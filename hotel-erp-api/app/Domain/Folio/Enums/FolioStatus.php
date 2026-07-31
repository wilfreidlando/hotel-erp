<?php

declare(strict_types=1);

namespace App\Domain\Folio\Enums;

/**
 * Folio lifecycle states.
 *
 *   OPEN      — stays open during the visit; charges + payments
 *               accumulate against the balance.
 *   CLOSED    — guest has checked out and the balance is zero.
 *               Locked — no further writes accepted.
 *   CANCELLED — folio opened in error and voided. Rare.
 */
enum FolioStatus: string
{
    case OPEN = 'OPEN';
    case CLOSED = 'CLOSED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Open',
            self::CLOSED => 'Closed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function isTerminal(): bool
    {
        return $this !== self::OPEN;
    }
}