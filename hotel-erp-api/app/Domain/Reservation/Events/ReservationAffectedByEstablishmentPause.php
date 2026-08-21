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
 *
 * Bug corrigé (chantier M9, 2026-08-21) : cette classe redéclarait
 * `establishmentId` comme sa propre propriété promue `readonly`, EN
 * PLUS de celle déjà déclarée par {@see DomainEvent}. À la
 * construction, `parent::__construct($establishmentId)` tentait
 * d'écrire la propriété héritée après que la promotion de l'enfant
 * l'ait déjà initialisée — PHP refuse toute écriture supplémentaire
 * sur une propriété `readonly` : `Error: Cannot modify readonly
 * property ...::$establishmentId`, **à chaque instanciation, sans
 * exception**. Le paramètre `$establishmentId2` mort (jamais utilisé)
 * laissait deviner une tentative de contournement inachevée. Résultat
 * concret : `NotifyExistingReservationsOnPause` faisait fataliser le
 * listener dès qu'une réservation confirmée future existait
 * réellement à reclasser — la fonctionnalité M1-14 n'a jamais
 * fonctionné de bout en bout. Suivant le patron déjà correct des
 * autres événements du domaine (`GuaranteeTaken`, `GuaranteeWaived`,
 * …) : ne pas redéclarer `establishmentId`, se contenter de le
 * transmettre au parent qui porte seul la propriété.
 */
final class ReservationAffectedByEstablishmentPause extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}
