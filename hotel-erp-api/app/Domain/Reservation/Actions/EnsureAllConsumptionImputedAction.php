<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Reservation\Exceptions\UnimputedConsumptionException;
use App\Domain\Services\Models\MinibarConsumption;

/**
 * Chantier 4 — M14-16/M14-É6 : avant de finaliser un check-out, aucune
 * consommation ne doit rester en dehors du folio. Deux sources
 * connues aujourd'hui peuvent porter une consommation « en attente
 * d'imputation » plutôt que déjà transférée :
 *
 *   - {@see PosSale} en statut `open` (ni payée, ni transférée au folio)
 *   - {@see MinibarConsumption} pas encore postée (`posted_to_folio_at`
 *     encore `null`)
 *
 * Règle testable sans HTTP ni interface — le point d'entrée
 * (`CheckInOutController::checkOut`) délègue, il ne décide pas.
 *
 * Zone ouverte non tranchée (M14-Q1) : que faire d'un check-out
 * bloqué par une consommation non imputée pour un client pressé ?
 * La recommandation documentée (autoriser le départ, solde couvert
 * par la garantie) n'est pas encore arbitrée — cette Action applique
 * la règle tranchée M14-16 littéralement (blocage), pas la
 * recommandation.
 *
 * Trouvé le 23 août 2026, en vérifiant le Chantier 10 (premier
 * check-out réel exercé de bout en bout depuis l'écriture de cette
 * Action) : le volet minibar interrogeait une colonne `status` que
 * `minibar_consumptions` n'a jamais eue — `MinibarConsumption::$fillable`
 * la déclare (avec `STATUS_PENDING`/`STATUS_POSTED`/`STATUS_DISPUTED`)
 * mais la migration ne pose que `posted_to_folio_at`, un timestamp
 * nullable. `500 column "status" does not exist` à chaque check-out
 * dès qu'une consommation minibar existait pour la réservation — en
 * pratique, à chaque check-out, cette Action étant appelée
 * systématiquement. Corrigé pour lire la vraie colonne. Le statut
 * `DISPUTED` déclaré côté modèle n'a aucune colonne pour l'exprimer —
 * signalé, non traité ici (redesign du modèle minibar, hors périmètre).
 */
final class EnsureAllConsumptionImputedAction
{
    public function execute(string $reservationId): void
    {
        $sources = [];

        if (PosSale::query()->where('reservation_id', $reservationId)->where('status', PosSale::STATUS_OPEN)->exists()) {
            $sources[] = 'point de vente';
        }

        if (MinibarConsumption::query()->where('reservation_id', $reservationId)->whereNull('posted_to_folio_at')->exists()) {
            $sources[] = 'minibar';
        }

        if ($sources !== []) {
            throw new UnimputedConsumptionException($reservationId, $sources);
        }
    }
}
