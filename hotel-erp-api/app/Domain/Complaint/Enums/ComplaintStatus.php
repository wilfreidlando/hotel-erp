<?php

declare(strict_types=1);

namespace App\Domain\Complaint\Enums;

/**
 * Lifecycle of a complaint (Vol.1 §Module 28).
 *
 *   OPEN          : reported, not yet investigated.
 *   INVESTIGATING : assigned, owner is gathering facts.
 *   RESOLVED      : root cause identified, action taken, awaiting
 *                   guest confirmation.
 *   CLOSED        : guest confirmed or SLA expired without re-opens.
 */
enum ComplaintStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';
    case CLOSED = 'CLOSED';

    public function isTerminal(): bool
    {
        return $this === self::CLOSED;
    }

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Ouverte',
            self::INVESTIGATING => 'En cours',
            self::RESOLVED => 'Résolue',
            self::CLOSED => 'Fermée',
        };
    }
}