<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

/**
 * Room status enum — reflects the physical state of a room at the front desk.
 *
 * Spec (Vol.1 §Module 2): snake_case string values exposed in the API.
 * Internal PHP case names remain SCREAMING_SNAKE_CASE for readability.
 *
 * Values (API contract — snake_case, matching frontend TypeScript types):
 *   vacant_clean        — cleaned, ready for sale
 *   vacant_dirty        — guest checked out, not yet cleaned
 *   occupied_clean      — occupied, room clean
 *   occupied_dirty     — occupied, needs cleaning
 *   inspected           — cleaned + inspected, premium readiness
 *   blocked            — blocked (generic)
 *   out_of_service     — out of service (undefined reason)
 *   out_of_order       — permanently unavailable / out of order
 */
enum RoomStatus: string
{
    case VACANT_CLEAN = 'vacant_clean';
    case VACANT_DIRTY = 'vacant_dirty';
    case OCCUPIED_CLEAN = 'occupied_clean';
    case OCCUPIED_DIRTY = 'occupied_dirty';
    case VACANT_INSPECTED = 'inspected';
    case BLOCKED = 'blocked';
    case OUT_OF_SERVICE = 'out_of_service';
    case OUT_OF_ORDER = 'out_of_order';

    /**
     * Human-readable label for UI display.
     */
    public function label(): string
    {
        return match ($this) {
            self::VACANT_CLEAN => 'Vacant – Clean',
            self::VACANT_DIRTY => 'Vacant – Dirty',
            self::OCCUPIED_CLEAN => 'Occupied – Clean',
            self::OCCUPIED_DIRTY => 'Occupied – Dirty',
            self::VACANT_INSPECTED => 'Inspected',
            self::BLOCKED => 'Blocked',
            self::OUT_OF_SERVICE => 'Out of Service',
            self::OUT_OF_ORDER => 'Out of Order',
        };
    }

    /**
     * Color hex for the room rack UI (status board).
     */
    public function color(): string
    {
        return match ($this) {
            self::VACANT_CLEAN => '#16A34A',     // green
            self::VACANT_DIRTY => '#DC2626',     // red
            self::OCCUPIED_CLEAN => '#2563EB',  // blue
            self::OCCUPIED_DIRTY => '#BE123C',   // rose
            self::VACANT_INSPECTED => '#059669', // emerald
            self::BLOCKED => '#9333EA',           // purple
            self::OUT_OF_SERVICE => '#6B7280',   // gray
            self::OUT_OF_ORDER => '#1F2937',      // dark gray
        };
    }

    /**
     * Is this room available for new guest assignment?
     */
    public function isAvailable(): bool
    {
        return $this->isAssignable();
    }

    /**
     * Vol.1 §Module 2 Règle de gestion:
     *   "Une chambre en statut 'Sale' ou 'En maintenance' ne peut
     *    pas être attribuée à une nouvelle réservation."
     *
     * A room is assignable when it is vacant AND cleaned/inspected.
     * Reserved-for-arrival rooms stay assignable to the specific
     * guest who holds the reservation.
     */
    public function isAssignable(): bool
    {
        return match ($this) {
            self::VACANT_CLEAN, self::VACANT_INSPECTED, self::OCCUPIED_CLEAN => true,
            default => false,
        };
    }

    /**
     * Is the room currently occupied by a guest?
     */
    public function isOccupied(): bool
    {
        return match ($this) {
            self::OCCUPIED_CLEAN, self::OCCUPIED_DIRTY => true,
            default => false,
        };
    }

    /**
     * Is the room blocked (any type)?
     */
    public function isBlocked(): bool
    {
        return match ($this) {
            self::BLOCKED, self::OUT_OF_SERVICE, self::OUT_OF_ORDER => true,
            default => false,
        };
    }
}
