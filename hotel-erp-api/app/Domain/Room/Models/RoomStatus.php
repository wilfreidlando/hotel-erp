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
 *   vacant_clean         — cleaned, ready for sale
 *   vacant_dirty         — guest checked out, not yet cleaned
 *   cleaning_in_progress  — housekeeping task started, not finished
 *   occupied_clean       — occupied, room clean
 *   occupied_dirty       — occupied, needs cleaning
 *   inspected            — cleaned + inspected, premium readiness
 *   blocked              — blocked (generic, often commercial)
 *   out_of_service       — out of service (temporary, counted in inventory)
 *   out_of_order         — permanently unavailable / out of order
 *
 * Chantier 17 (17 août 2026, ADR-0046, D-061bis) — supersède la specs
 * V1 M2 sur deux points :
 *  - « En nettoyage » est éclaté en `vacant_dirty` + `cleaning_in_progress`
 *    pour que la gouvernante distingue non-commencée d'en cours ;
 *  - « Réservée » n'est pas un statut (c'est une information de la
 *    réservation, M9) — ne figure pas dans l'enum.
 */
enum RoomStatus: string
{
    case VACANT_CLEAN = 'vacant_clean';
    case VACANT_DIRTY = 'vacant_dirty';
    case CLEANING_IN_PROGRESS = 'cleaning_in_progress';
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
            self::CLEANING_IN_PROGRESS => 'Cleaning in progress',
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
            self::VACANT_CLEAN => '#16A34A',       // green
            self::VACANT_DIRTY => '#B45309',       // amber-700 (sale, not started)
            self::CLEANING_IN_PROGRESS => '#0EA5E9', // sky-500 (in progress)
            self::OCCUPIED_CLEAN => '#2563EB',      // blue
            self::OCCUPIED_DIRTY => '#BE123C',       // rose
            self::VACANT_INSPECTED => '#059669',     // emerald
            self::BLOCKED => '#9333EA',             // purple
            self::OUT_OF_SERVICE => '#6B7280',      // gray (temporary)
            self::OUT_OF_ORDER => '#1F2937',        // dark gray (permanent)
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
     * Vol.1 §Module 2 — renforcée par D-061bis, M2-10, M2-11 :
     * une chambre n'est attribuable à une nouvelle réservation que
     * si elle est **vacante ET propre (ou inspectée)**. Une chambre
     * **occupée** n'est JAMAIS attribuable — pas même au client qui
     * la libère dans la même seconde, ni à un autre client lors d'un
     * changement de réservation (re-targeting). La transition passe
     * obligatoirement par un état intermédiaire (`VACANT_DIRTY` ou
     * `CLEANING_IN_PROGRESS`).
     *
     * Référence : ADR-0046, chantier 17 Vague 1 (M2-É1 fermé).
     */
    public function isAssignable(): bool
    {
        return match ($this) {
            self::VACANT_CLEAN,
            self::VACANT_INSPECTED => true,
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
     * Is the room in a housekeeping transition (sale non commencée
     * ou ménage en cours) ? Distinct des états d'indisponibilité —
     * une chambre en transition housekeeping est techniquement
     * non-vacante (la précédente est encore marquée occupée), mais
     * bientôt prête.
     */
    public function isInHousekeeping(): bool
    {
        return match ($this) {
            self::VACANT_DIRTY, self::CLEANING_IN_PROGRESS => true,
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
