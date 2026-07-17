<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Models;

/**
 * Vol.1 §Module 15 — Housekeeping task status.
 *
 *   PENDING     — created, awaiting agent pickup
 *   IN_PROGRESS — agent started the clean
 *   COMPLETED   — agent marked the room clean (awaits inspection)
 *   INSPECTED   — gouvernante approved the work
 *   CANCELLED   — task was a false alarm (room was already clean,
 *                 room moved to OUT_OF_SERVICE, etc.)
 *
 * Normal flow: PENDING → IN_PROGRESS → COMPLETED → INSPECTED.
 * CANCELLED is reachable from any non-terminal state.
 */
enum HousekeepingTaskStatus: string
{
    case PENDING = 'PENDING';
    case IN_PROGRESS = 'IN_PROGRESS';
    case COMPLETED = 'COMPLETED';
    case INSPECTED = 'INSPECTED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'À faire',
            self::IN_PROGRESS => 'En cours',
            self::COMPLETED => 'Terminée, à inspecter',
            self::INSPECTED => 'Inspectée',
            self::CANCELLED => 'Annulée',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::INSPECTED || $this === self::CANCELLED;
    }

    public function canTransitionTo(self $next): bool
    {
        if ($this === $next) {
            return true;
        }
        if ($this->isTerminal()) {
            return false; // INSPECTED / CANCELLED are absorbing
        }
        return match ($this) {
            self::PENDING => in_array($next, [self::IN_PROGRESS, self::CANCELLED], true),
            self::IN_PROGRESS => in_array($next, [self::COMPLETED, self::CANCELLED], true),
            // COMPLETED → IN_PROGRESS is the rework loop (CDC § 5).
            self::COMPLETED => in_array($next, [self::INSPECTED, self::CANCELLED, self::IN_PROGRESS], true),
            default => false,
        };
    }
}
