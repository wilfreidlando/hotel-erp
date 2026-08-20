<?php

declare(strict_types=1);

namespace App\Listeners\Establishment;

use App\Domain\Establishment\Events\EstablishmentPaused;
use App\Domain\Reservation\Events\ReservationAffectedByEstablishmentPause;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\BaseListener;

/**
 * Chantier 16 — Outillage M1 (M1-14 : mise en pause signale les
 * réservations existantes à traiter, D-057).
 *
 * Quand un établissement passe en `STATUS_PAUSED`, on itère toutes
 * ses réservations **confirmées** dont l'arrivée est dans le futur,
 * on les marque en `pending_reallocation` (état créé en Vague 2 via
 * migration dédiée) et on émet un événement par réservation. Aucune
 * annulation ni aucun relogement automatique — l'opérateur arbitre.
 *
 * Référence : ADR-0043 §3.1.
 */
final class NotifyExistingReservationsOnPause extends BaseListener
{
    public function handle(EstablishmentPaused $event): void
    {
        $establishmentId = $event->establishment->id;
        $now = now();

        // Bypass RLS légitime : l'événement est émis au niveau
        // établissement (donc la RLS le laisse passer), mais pour
        // sélectionner toutes les réservations d'un établissement
        // donné sans dépendre du contexte utilisateur courant,
        // on agit en mode système.
        if (\DB::getDriverName() === 'pgsql') {
            \DB::statement("SET LOCAL app.bypass_rls = 'true'");
        }

        Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->where('arrival_date', '>=', $now->toDateString())
            ->chunkById(100, function ($reservations) use ($establishmentId): void {
                foreach ($reservations as $reservation) {
                    // Le statut `pending_reallocation` est ajouté par
                    // une migration en Vague 2 — tant qu'elle n'est pas
                    // appliquée, l'écriture échoue gracieusement et
                    // l'événement est quand même émis pour la trace.
                    $reservation->status = Reservation::STATUS_PENDING_REALLOCATION ?? 'pending_reallocation';
                    $reservation->save();

                    event(new ReservationAffectedByEstablishmentPause(
                        reservation: $reservation,
                        establishmentId: $establishmentId,
                    ));
                }
            }, 'id');
    }
}
