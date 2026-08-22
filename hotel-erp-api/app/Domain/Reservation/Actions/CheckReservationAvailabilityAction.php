<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use Carbon\CarbonImmutable;

/**
 * Module 9 — Disponibilité d'une catégorie de chambre pour un séjour.
 *
 * M9-6/M9-7 (« la disponibilité est vérifiée en temps réel », « la
 * disponibilité affichée ne dépasse jamais la disponibilité réelle »)
 * — jusqu'à ce chantier, **aucun code du dépôt ne vérifiait la
 * disponibilité avant de créer une réservation**, ni en ligne
 * (`CreateReservationAction`) ni hors-ligne (`UpsertReservationAction`).
 * Chantier 5, Lot 7 (M9-É8) ferme les deux à la fois : une remontée
 * hors-ligne qui ne revaliderait que côté sync, sans que le chemin en
 * ligne soit lui-même protégé, aurait laissé le double-booking par le
 * chemin le plus emprunté.
 *
 * Algorithme (le seul non ambigu tant que M9-É2/M9-É3 — allotements,
 * overbooking — restent hors périmètre, donc aucune tolérance de
 * dépassement n'existe encore) :
 *
 *   disponible = (chambres de la catégorie)
 *              - (chambres bloquées/hors-service dont le blocage
 *                 recouvre le séjour demandé)
 *              - (réservations actives — ni annulées ni no-show — de
 *                 la même catégorie dont le séjour recouvre celui demandé)
 *
 * Une réservation ne porte qu'une **catégorie** à la création (M9-3) —
 * la chambre précise n'est attribuée qu'au check-in. La disponibilité
 * se calcule donc au niveau du pool de catégorie, jamais chambre par
 * chambre.
 */
final class CheckReservationAvailabilityAction
{
    public function isAvailable(
        string $establishmentId,
        string $roomCategoryId,
        CarbonImmutable $checkInDate,
        CarbonImmutable $checkOutDate,
        ?string $excludingReservationId = null,
    ): bool {
        $totalRooms = Room::query()
            ->where('establishment_id', $establishmentId)
            ->where('room_category_id', $roomCategoryId)
            ->count();

        if ($totalRooms === 0) {
            return false;
        }

        $blockedRooms = Room::query()
            ->where('establishment_id', $establishmentId)
            ->where('room_category_id', $roomCategoryId)
            ->whereIn('status', [
                RoomStatus::BLOCKED->value,
                RoomStatus::OUT_OF_SERVICE->value,
                RoomStatus::OUT_OF_ORDER->value,
            ])
            ->where(function ($q) use ($checkInDate) {
                // Un blocage sans date de retour est indéfini — il
                // recouvre tout séjour futur. Un blocage dont le
                // retour est prévu avant l'arrivée demandée ne
                // retire rien à cette disponibilité future.
                $q->whereNull('blocked_until')
                    ->orWhere('blocked_until', '>=', $checkInDate);
            })
            ->count();

        $overlappingReservations = Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->where('room_category_id', $roomCategoryId)
            // Chantier 24 — M9-É19 : source unique des statuts qui
            // occupent réellement une chambre (holdsRoom()). L'ancien
            // whereNotIn([CANCELLED, NO_SHOW]) traitait à tort DRAFT,
            // PENDING et — bug opérationnel réel — CHECKED_OUT comme
            // occupant la catégorie, bloquant indéfiniment sa
            // disponibilité après le départ du client.
            ->holdingRoom()
            // Intervalles semi-ouverts [check_in, check_out) — un
            // départ le jour même d'une arrivée n'est pas un conflit,
            // la chambre tourne.
            ->where('check_in_date', '<', $checkOutDate)
            ->where('check_out_date', '>', $checkInDate)
            ->when(
                $excludingReservationId !== null,
                fn ($q) => $q->where('id', '!=', $excludingReservationId),
            )
            ->count();

        return ($totalRooms - $blockedRooms - $overlappingReservations) > 0;
    }
}
