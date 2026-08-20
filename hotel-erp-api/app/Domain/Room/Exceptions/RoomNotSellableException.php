<?php

declare(strict_types=1);

namespace App\Domain\Room\Exceptions;

use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use RuntimeException;

/**
 * M3-É1 — Levée quand une chambre est demandée pour la **vente**
 * (M9 moteur de réservation, M10 distribution, M11 booking engine)
 * sans remplir les deux conditions :
 *  1. Statut attribuable (`isAssignable`) ;
 *  2. Catégorie M3 assignée (cf. M3-3).
 *
 * C'est l'union de `RoomNotAssignableException` (statut) et d'un
 * signal explicite « pas de catégorie ». L'UI peut afficher le
 * motif exact (`reason` ou `has_category`).
 *
 * Référence : M3-É1 — chambre sans catégorie possible, à signaler.
 */
final class RoomNotSellableException extends RuntimeException
{
    public function __construct(
        public readonly Room $room,
        public readonly RoomStatus $status,
        public readonly bool $isWithoutCategory,
    ) {
        $reasons = [];
        if (! $status->isAssignable()) {
            $reasons[] = sprintf('statut %s non attribuable', $status->value);
        }
        if ($isWithoutCategory) {
            $reasons[] = 'aucune catégorie M3 assignée';
        }

        parent::__construct(sprintf(
            'Chambre %s non vendable : %s.',
            $room->number,
            implode(' · ', $reasons),
        ));
    }
}
