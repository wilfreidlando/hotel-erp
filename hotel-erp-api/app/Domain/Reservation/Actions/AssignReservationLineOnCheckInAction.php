<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Room\Exceptions\NoAssignableReservationLineException;
use App\Domain\Support\BaseAction;

/**
 * Chantier 8 — C7/C8/C9 (M14-É5) : cette règle vivait, dupliquée et
 * divergente, directement dans {@see \App\Http\Controllers\Api\V1\Reservation\CheckInOutController::checkIn()} —
 * un second exemplaire de la même décision que {@see \App\Domain\Room\Actions\AssignRoomToReservationAction}
 * (M2-É8, chantier 24) porte déjà correctement pour le flux
 * d'attribution manuelle.
 *
 * La copie du contrôleur n'avait pas reçu le correctif M2-É8 : elle
 * cherchait la ligne libre APRÈS avoir déjà fait passer la chambre en
 * occupée (`ChangeRoomStatusAction` appelé avant), et ne levait aucune
 * exception si aucune ligne n'était libre — la chambre restait occupée
 * sans lien vers un séjour réel, silencieusement (« chambre fantôme »,
 * exactement le défaut que M2-É8 a fermé ailleurs). Extraite ici avec
 * la garde manquante, appelée par le contrôleur AVANT toute mutation
 * de la chambre.
 *
 * Ne mute PAS la chambre — {@see \App\Domain\Room\Actions\ChangeRoomStatusAction}
 * reste le seul point d'entrée pour ça côté check-in, afin de ne pas
 * changer la mécanique d'événement (`RoomStatusChanged` et ses
 * écouteurs) déjà en place. Cette action ne fait qu'une chose :
 * trouver la ligne à attacher, ou refuser.
 */
final class AssignReservationLineOnCheckInAction extends BaseAction
{
    public function execute(string $reservationId, string $roomId): ReservationLine
    {
        return $this->transaction(function () use ($reservationId, $roomId): ReservationLine {
            $line = ReservationLine::query()
                ->where('reservation_id', $reservationId)
                ->whereNull('room_id')
                ->orderBy('check_in_date')
                ->first();

            if ($line === null) {
                throw new NoAssignableReservationLineException($roomId, $reservationId);
            }

            $line->update([
                'room_id' => $roomId,
                'status' => 'ASSIGNED',
            ]);

            return $line->fresh();
        }) ?? throw new \RuntimeException('Failed to assign reservation line.');
    }
}
