<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Models;

/**
 * Vol.1 §Module 16 — Maintenance ticket status.
 *
 * OPEN        — newly created, room blocked, awaiting technician
 * IN_PROGRESS — technician assigned and working
 * RESOLVED    — fix done but not yet verified (room still blocked)
 * CLOSED      — verified and room returned to service
 * CANCELLED   — ticket was a false alarm or superseded
 *
 * Only the OPEN → IN_PROGRESS → RESOLVED → CLOSED transitions are
 * normal. CANCELLED is reachable from any pre-CLOSED state.
 */
enum MaintenanceTicketStatus: string
{
    case OPEN = 'OPEN';
    case IN_PROGRESS = 'IN_PROGRESS';
    case RESOLVED = 'RESOLVED';
    case CLOSED = 'CLOSED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Ouvert',
            self::IN_PROGRESS => 'En cours',
            self::RESOLVED => 'Résolu',
            self::CLOSED => 'Fermé',
            self::CANCELLED => 'Annulé',
        };
    }

    public function isTerminal(): bool
    {
        return match ($this) {
            self::CLOSED, self::CANCELLED => true,
            default => false,
        };
    }

    public function canTransitionTo(self $next): bool
    {
        if ($this === $next) {
            return true;
        }
        if ($this->isTerminal()) {
            return false; // CLOSED/CANCELLED are absorbing states
        }
        return match ($this) {
            self::OPEN => in_array($next, [self::IN_PROGRESS, self::RESOLVED, self::CLOSED, self::CANCELLED], true),
            self::IN_PROGRESS => in_array($next, [self::RESOLVED, self::CLOSED, self::CANCELLED], true),
            self::RESOLVED => in_array($next, [self::CLOSED, self::CANCELLED], true),
            default => false,
        };
    }
}
