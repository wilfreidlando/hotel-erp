<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

/**
 * M2-É4 — Matrice de classification des transitions de statut des
 * chambres.
 *
 * Réponse à la correction de cadrage du porteur produit (« pas de
 * statuts en dur, pas de table, mais des enums ») : les transitions
 * sont une **constante du domaine hôtelier** — la même pour tout
 * établissement. Elles ne sont pas une configuration par tenant.
 * Elles ne sont pas non plus du code ad-hoc dans une action : c'est
 * une matrice typée, exprimée en énumérations PHP, où chaque
 * transition porte une valeur d'enum `RoomStatusTransitionKind`.
 *
 * Règle de classification (cf. fiche M2 §Q2) :
 *  - **Habituelle** : suit le cycle de vie normal (ménage ordonné,
 *    check-in/check-out par les états attendus, blocage
 *    commercial).
 *  - **Inhabituelle** : saut d'étape, contournement ou cas
 *    exceptionnel. **Autorisée** — un client qui part sans prévenir,
 *    une chambre débloquée hors-ligne par le technicien, un
 *    surclassement express, etc. Tracée pour l'analyse BI
 *    post-mortem.
 *
 * Pas de tier "forbidden" : on n'empêche jamais une transition. Le
 * terrain gagne à ne pas être bloqué.
 */
final class RoomStatusTransition
{
    /**
     * Matrice from → to → classification. Toutes les combinaisons
     * non listées sont implicitement `Habitual` (cf. `classify`).
     *
     * @var array<string, array<string, RoomStatusTransitionKind>>
     */
    private const MATRIX = [
        // === Cycle de vie normal ===
        'vacant_clean->vacant_dirty' => RoomStatusTransitionKind::HABITUAL,
        'vacant_clean->inspected' => RoomStatusTransitionKind::HABITUAL,
        'inspected->vacant_clean' => RoomStatusTransitionKind::HABITUAL,
        'vacant_dirty->cleaning_in_progress' => RoomStatusTransitionKind::HABITUAL,
        'cleaning_in_progress->vacant_clean' => RoomStatusTransitionKind::HABITUAL,
        'cleaning_in_progress->inspected' => RoomStatusTransitionKind::HABITUAL,

        // Check-in : vacant_clean ou inspected → occupied_clean
        'vacant_clean->occupied_clean' => RoomStatusTransitionKind::HABITUAL,
        'inspected->occupied_clean' => RoomStatusTransitionKind::HABITUAL,

        // Pendant séjour : variation de propreté sans check-out
        'occupied_clean->occupied_dirty' => RoomStatusTransitionKind::HABITUAL,
        'occupied_dirty->occupied_clean' => RoomStatusTransitionKind::HABITUAL,

        // Check-out : passage obligatoire par sale
        'occupied_clean->vacant_dirty' => RoomStatusTransitionKind::HABITUAL,
        'occupied_dirty->vacant_dirty' => RoomStatusTransitionKind::HABITUAL,

        // === Indisponibilités temporaires (BLOCKED) ===
        'vacant_clean->blocked' => RoomStatusTransitionKind::HABITUAL,
        'vacant_dirty->blocked' => RoomStatusTransitionKind::HABITUAL,
        'cleaning_in_progress->blocked' => RoomStatusTransitionKind::HABITUAL,
        'inspected->blocked' => RoomStatusTransitionKind::HABITUAL,
        'blocked->vacant_clean' => RoomStatusTransitionKind::HABITUAL,
        'blocked->vacant_dirty' => RoomStatusTransitionKind::HABITUAL,

        // === Indisponibilités techniques (OUT_OF_SERVICE) ===
        'vacant_clean->out_of_service' => RoomStatusTransitionKind::HABITUAL,
        'vacant_dirty->out_of_service' => RoomStatusTransitionKind::HABITUAL,
        'cleaning_in_progress->out_of_service' => RoomStatusTransitionKind::HABITUAL,
        'inspected->out_of_service' => RoomStatusTransitionKind::HABITUAL,
        'out_of_service->vacant_clean' => RoomStatusTransitionKind::HABITUAL,
        'out_of_service->vacant_dirty' => RoomStatusTransitionKind::HABITUAL,

        // === Transitions inhabituelles (autorisées mais signalées) ===
        // Check-in sans ménage préalable
        'vacant_dirty->occupied_clean' => RoomStatusTransitionKind::UNUSUAL,
        'cleaning_in_progress->occupied_clean' => RoomStatusTransitionKind::UNUSUAL,
        // Saut direct de propre à propre (sans passer par sale)
        'occupied_clean->vacant_clean' => RoomStatusTransitionKind::UNUSUAL,
        // Sortie client d'occupée vers hors service (sans check-out)
        'occupied_clean->out_of_service' => RoomStatusTransitionKind::UNUSUAL,
        'occupied_dirty->out_of_service' => RoomStatusTransitionKind::UNUSUAL,
        // Désaffectation : retour d'une chambre OUT_OF_ORDER
        'out_of_order->vacant_clean' => RoomStatusTransitionKind::UNUSUAL,
    ];

    /**
     * Classifie une transition. Toute transition non explicitement
     * listée est implicitement `Habitual` — défaut permissif (cf. Q2).
     */
    public static function classify(
        RoomStatus $from,
        RoomStatus $to,
    ): RoomStatusTransitionKind {
        if ($from === $to) {
            return RoomStatusTransitionKind::HABITUAL; // noop
        }

        $key = $from->value.'->'.$to->value;

        return self::MATRIX[$key] ?? RoomStatusTransitionKind::HABITUAL;
    }
}
