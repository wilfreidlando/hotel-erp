<?php

declare(strict_types=1);

namespace App\Domain\Room\Exceptions;

use RuntimeException;

/**
 * Chantier 24 — M2-É8 : levée avant toute mutation de la chambre
 * quand la réservation cible n'a aucune ligne libre à laquelle
 * l'attacher (aucune ligne, ou toutes déjà assignées) — empêche
 * qu'une chambre passe en occupée sans lien réel vers un séjour.
 */
final class NoAssignableReservationLineException extends RuntimeException
{
    public function __construct(
        public readonly string $roomId,
        public readonly string $reservationId,
    ) {
        parent::__construct(sprintf(
            "Room '%s' cannot be assigned: reservation '%s' has no reservation line without a room "
            . "(either it has none, or every line is already assigned — use the transfer flow instead).",
            $roomId,
            $reservationId,
        ));
    }
}
