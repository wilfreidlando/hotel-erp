<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Models;

/**
 * Module 9 — Reservation status (Vol.1 §Module 9).
 *
 * State machine for the reservation lifecycle. Mirrors the CHECK
 * constraint on `reservations.status` (see the migration); the PHP
 * enum is the source of truth for transitions.
 *
 *   DRAFT                 — clerk is composing the booking, not yet sent
 *   PENDING               — sent to a channel, awaiting confirmation
 *   CONFIRMED             — confirmed by hotel / channel
 *   GUARANTEED            — guarantee (card, deposit) captured
 *   CHECKED_IN            — guest in-house
 *   CHECKED_OUT           — stay completed
 *   CANCELLED             — cancelled at any point before CHECKED_OUT
 *   NO_SHOW               — guest did not arrive; one-night penalty posted
 *   PENDING_REALLOCATION  — Chantier 16 (M1-14, D-057) : l'établissement
 *                           vient d'être mis en pause et la réservation
 *                           doit être traitée (relogement, annulation,
 *                           confirmation en exception) par un opérateur.
 *
 * Terminal states: CHECKED_OUT, CANCELLED.
 *
 * The transition graph is enforced via {@see canTransitionTo()}; the
 * corresponding CHECK constraint at the DB level is a safety net for
 * direct SQL writes.
 */
enum ReservationStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING = 'PENDING';
    case CONFIRMED = 'CONFIRMED';
    case GUARANTEED = 'GUARANTEED';
    case CHECKED_IN = 'CHECKED_IN';
    case CHECKED_OUT = 'CHECKED_OUT';
    case CANCELLED = 'CANCELLED';
    case NO_SHOW = 'NO_SHOW';
    case PENDING_REALLOCATION = 'PENDING_REALLOCATION';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Brouillon',
            self::PENDING => 'En attente',
            self::CONFIRMED => 'Confirmée',
            self::GUARANTEED => 'Garantie',
            self::CHECKED_IN => 'Arrivée',
            self::CHECKED_OUT => 'Départ',
            self::CANCELLED => 'Annulée',
            self::NO_SHOW => 'No-show',
            self::PENDING_REALLOCATION => 'À traiter (établissement en pause)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => '#9CA3AF',          // gray
            self::PENDING => '#F59E0B',        // amber
            self::CONFIRMED => '#2563EB',      // blue
            self::GUARANTEED => '#059669',     // emerald
            self::CHECKED_IN => '#16A34A',     // green
            self::CHECKED_OUT => '#1F2937',    // dark gray
            self::CANCELLED => '#DC2626',      // red
            self::NO_SHOW => '#BE123C',        // rose
            self::PENDING_REALLOCATION => '#7C3AED', // violet
        };
    }

    /**
     * Is this a terminal state? Once reached, no further transition
     * is possible (terminal states are absorbing in the state graph).
     */
    public function isTerminal(): bool
    {
        return match ($this) {
            self::CHECKED_OUT, self::CANCELLED => true,
            default => false,
        };
    }

    /**
     * Can the reservation move from the current state to `$next`?
     *
     * Normal path: DRAFT → PENDING → CONFIRMED → GUARANTEED →
     *             CHECKED_IN → CHECKED_OUT
     *
     * Side branches:
     *   - Any pre-terminal state → CANCELLED (guest cancels)
     *   - CONFIRMED, GUARANTEED → NO_SHOW (guest doesn't arrive)
     *   - PENDING_REALLOCATION → CONFIRMED / GUARANTEED / CHECKED_IN /
     *     CANCELLED / NO_SHOW (opérateur arbitre après reprise de
     *     l'établissement ou décision explicite, D-057)
     */
    public function canTransitionTo(self $next): bool
    {
        if ($this === $next) {
            return true;
        }
        if ($this->isTerminal()) {
            return false;
        }

        // Cancellation is possible from any non-terminal state.
        if ($next === self::CANCELLED) {
            return true;
        }

        // No-show is recorded when the guest was expected to arrive
        // and didn't. We accept it from CONFIRMED / GUARANTEED /
        // CHECKED_IN (very late no-show, guest already left) — but
        // not from DRAFT / PENDING (no commitment yet) nor from a
        // terminal state.
        if ($next === self::NO_SHOW) {
            return in_array($this, [self::CONFIRMED, self::GUARANTEED, self::CHECKED_IN], true);
        }

        // PENDING_REALLOCATION — l'opérateur arbitre. Toute transition
        // hors terminal est licite.
        if ($this === self::PENDING_REALLOCATION) {
            return in_array($next, [
                self::CONFIRMED, self::GUARANTEED, self::CHECKED_IN,
                self::CANCELLED, self::NO_SHOW,
            ], true);
        }

        return match ($this) {
            self::DRAFT => in_array($next, [self::PENDING, self::CONFIRMED], true),
            self::PENDING => in_array($next, [self::CONFIRMED], true),
            self::CONFIRMED => in_array($next, [self::GUARANTEED, self::CHECKED_IN, self::PENDING_REALLOCATION], true),
            self::GUARANTEED => in_array($next, [self::CHECKED_IN, self::PENDING_REALLOCATION], true),
            self::CHECKED_IN => in_array($next, [self::CHECKED_OUT, self::PENDING_REALLOCATION], true),
            default => false,
        };
    }

    /**
     * Statuses that still occupy a physical room — used by the
     * availability endpoint to exclude free rooms from the count.
     *
     * PENDING_REALLOCATION continue d'occuper la chambre tant que
     * l'opérateur n'a pas arbitré — la chambre reste « retenue » pour
     * ne pas être proposée à un autre client par inadvertance.
     */
    public function holdsRoom(): bool
    {
        return match ($this) {
            self::CONFIRMED, self::GUARANTEED, self::CHECKED_IN,
            self::PENDING_REALLOCATION => true,
            default => false,
        };
    }

    /**
     * Chantier 24 — M9-É19 : source unique des statuts "occupant une
     * chambre", pour que `CheckReservationAvailabilityAction` (qui
     * fait autorité à la création) et `ReservationController::availability()`
     * (l'écran de disponibilité) ne puissent plus diverger — ils
     * réimplémentaient chacun leur propre liste de statuts en dur,
     * incohérente entre elles et avec `holdsRoom()`.
     *
     * @return list<string>
     */
    public static function holdingRoomValues(): array
    {
        return array_values(array_map(
            fn (self $s) => $s->value,
            array_filter(self::cases(), fn (self $s) => $s->holdsRoom()),
        ));
    }
}
