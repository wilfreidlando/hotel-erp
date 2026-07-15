<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

/**
 * Vol.1 §Module 2 — Reason for blocking a room.
 *
 * The legacy `blocked_reason` was a free-text string. To produce auditable
 * analytics and route work to the right team (housekeeping vs. technical
 * service vs. commercial), we now require a typed reason.
 *
 * - VIP_RESERVATION: the room is held for a VIP arrival (commercial)
 * - MAINTENANCE:     the technical service has opened a ticket
 * - DEEP_CLEANING:   post-incident deep clean (housekeeping)
 * - RENOVATION:      long-term works, projected return date required
 * - OUT_OF_ORDER:    permanently unavailable (Vol.1 rule: requires
 *                    reason + blocked_until)
 * - OTHER:           catch-all, requires a free-text note
 */
enum BlockReason: string
{
    case VIP_RESERVATION = 'VIP_RESERVATION';
    case MAINTENANCE = 'MAINTENANCE';
    case DEEP_CLEANING = 'DEEP_CLEANING';
    case RENOVATION = 'RENOVATION';
    case OUT_OF_ORDER = 'OUT_OF_ORDER';
    case OTHER = 'OTHER';

    /**
     * Does this reason category require a projected return date?
     * (Vol.1: "Le passage au statut 'Hors service' nécessite un motif
     *  obligatoire et une date de retour prévisionnelle.")
     */
    public function requiresReturnDate(): bool
    {
        return match ($this) {
            self::MAINTENANCE, self::RENOVATION, self::OUT_OF_ORDER => true,
            default => false,
        };
    }

    /**
     * Human-readable label for UI display.
     */
    public function label(): string
    {
        return match ($this) {
            self::VIP_RESERVATION => 'Réservation VIP',
            self::MAINTENANCE => 'Maintenance technique',
            self::DEEP_CLEANING => 'Nettoyage approfondi',
            self::RENOVATION => 'Rénovation',
            self::OUT_OF_ORDER => 'Hors service',
            self::OTHER => 'Autre',
        };
    }
}
