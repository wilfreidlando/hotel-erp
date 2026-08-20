<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Events;

use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\DomainEvent;

/**
 * Chantier 16 — Outillage M1 (M1-14 : mise en pause signale les
 * réservations existantes à traiter).
 *
 * Émis par `NotifyExistingReservationsOnPause` (listener sur
 * `EstablishmentPaused`) pour **chaque** réservation confirmée dont
 * l'arrivée est dans le futur au moment de la mise en pause. L'événement
 * est consommé côté notifications pour informer l'opérateur, et
 * potentiellement par le moteur de réservation pour marquer la
 * réservation en `pending_reallocation`.
 *
 * Conformément à D-057, **aucune décision automatique** : le sort final
 * (relogement, annulation, confirmation en exception) reste à la main
 * de l'opérateur, tracée par audit.
 *
 * Référence : M1-14, ADR-0043 §3.1, D-057.
 */
final class ReservationAffectedByEstablishmentPause extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $establishmentId,
        string $establishmentId2 = '',
    ) {
        parent::__construct($establishmentId);
    }
}
