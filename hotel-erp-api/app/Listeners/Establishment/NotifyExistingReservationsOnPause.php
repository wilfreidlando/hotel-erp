<?php

declare(strict_types=1);

namespace App\Listeners\Establishment;

use App\Domain\Establishment\Events\EstablishmentPaused;
use App\Domain\Reservation\Events\ReservationAffectedByEstablishmentPause;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationStatus;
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

        // Bug corrigé (chantier M9, 2026-08-20) : ce listener référençait
        // `Reservation::STATUS_CONFIRMED` / `Reservation::STATUS_PENDING_REALLOCATION`,
        // deux constantes de classe qui n'ont jamais existé sur le modèle
        // (le statut est porté par l'enum {@see ReservationStatus}) — fatal
        // PHP au premier appel. Il filtrait aussi sur une colonne
        // `arrival_date` inexistante ; la vraie colonne est `check_in_date`
        // (cf. le commentaire de la migration
        // 2026_08_17_000006_add_pending_reallocation_status.php).
        Reservation::query()
            ->where('establishment_id', $establishmentId)
            ->where('status', ReservationStatus::CONFIRMED->value)
            ->where('check_in_date', '>=', $now->toDateString())
            ->chunkById(100, function ($reservations) use ($establishmentId): void {
                foreach ($reservations as $reservation) {
                    $reservation->status = ReservationStatus::PENDING_REALLOCATION;
                    $reservation->save();

                    event(new ReservationAffectedByEstablishmentPause(
                        reservation: $reservation,
                        establishmentId: $establishmentId,
                    ));
                }
            }, 'id');
    }
}
