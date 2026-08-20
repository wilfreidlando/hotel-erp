<?php

declare(strict_types=1);

namespace App\Domain\Room\Models;

/**
 * Classification d'une transition de statut de chambre.
 *
 * `Habitual` : transition qui représente le cycle de vie normal d'une
 * chambre (check-in, check-out, ménage, inspection).
 *
 * `Unusual` : transition qui dévie du cycle attendu. Elle reste
 * **autorisée** (Q2 fiche M2) — un client qui part sans prévenir,
 * une chambre débloquée hors-ligne par le technicien, un
 * surclassement express — ce sont des cas réels qu'on ne veut pas
 * bloquer. Mais elle est **tracée** avec un flag dans
 * `room_status_history.transition_kind` et un log `warning` pour
 * l'analyse BI post-mortem.
 *
 * Volontairement binaire : pas de tier "forbidden". Le terrain gagne
 * à ne pas être bloqué. La donnée gagne à être tracée.
 */
enum RoomStatusTransitionKind: string
{
    case HABITUAL = 'habitual';
    case UNUSUAL = 'unusual';
}
