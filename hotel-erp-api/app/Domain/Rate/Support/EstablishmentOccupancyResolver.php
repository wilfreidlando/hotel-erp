<?php

declare(strict_types=1);

namespace App\Domain\Rate\Support;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use Carbon\CarbonImmutable;

/**
 * Chantier 28 — ADR-0060 §3.1 : taux d'occupation prévisionnel d'un
 * établissement pour une nuit donnée, utilisé par le moteur de calcul
 * pour évaluer les règles de rendement `OCCUPANCY_ABOVE`/`OCCUPANCY_BELOW`.
 *
 * Même patron de requête que `GenerateKpiSnapshotAction` (M40, taux
 * constaté a posteriori) — ici appliqué à une date future, sur les
 * réservations déjà prises pour estimer l'occupation à venir.
 */
final class EstablishmentOccupancyResolver
{
    /**
     * Chambres vendables ÷ chambres avec une réservation active
     * couvrant `$night`, en pourcentage (0-100). 0 si l'établissement
     * n'a aucune chambre vendable.
     */
    public function occupancyPercentFor(string $establishmentId, CarbonImmutable $night): float
    {
        $totalRooms = Room::query()
            ->where('establishment_id', $establishmentId)
            ->count();

        if ($totalRooms === 0) {
            return 0.0;
        }

        $roomsSold = Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->whereDate('check_in_date', '<=', $night->toDateString())
            ->whereDate('check_out_date', '>', $night->toDateString())
            ->whereIn('status', [
                ReservationStatus::CONFIRMED->value,
                ReservationStatus::GUARANTEED->value,
                ReservationStatus::CHECKED_IN->value,
                ReservationStatus::CHECKED_OUT->value,
            ])
            ->count();

        return round(($roomsSold / $totalRooms) * 100, 2);
    }
}
