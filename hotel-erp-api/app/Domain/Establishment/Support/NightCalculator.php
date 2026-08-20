<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Support;

use Carbon\CarbonImmutable;

/**
 * Règle métier — calcul de la nuitée à partir des heures d'arrivée et
 * de départ configurées par l'établissement.
 *
 * Chaque hôtel fixe ses heures d'arrivée (`check_in_time`) et de
 * départ (`check_out_time`) dans sa configuration d'établissement.
 * Ce sont ces heures — et non la seule différence de dates — qui
 * bornent la nuitée : une nuit court de l'heure d'arrivée du jour N à
 * l'heure de départ du jour N+1.
 *
 * Formule retenue (arbitrage du porteur produit, option A) :
 *
 *     nuits = max(1, ceil( durée_en_heures(arrivée, départ) / 24 ))
 *
 * où `arrivée` = date d'arrivée à l'heure d'arrivée configurée et
 * `départ` = date de départ à l'heure de départ configurée.
 *
 * La règle est volontairement pure : elle ne lit aucune base, aucune
 * interface, aucun réseau (règle de travail n° 6). Les heures lui
 * sont passées en paramètre ; la résolution de la configuration de
 * l'établissement est la responsabilité de l'appelant.
 *
 * Le départ tardif au-delà de l'heure de départ configurée ne compte
 * pas comme une nuitée supplémentaire : il fait l'objet d'une action
 * distincte (« libération tardive ») qui ajoute des heures
 * supplémentaires à la facture, au tarif horaire configuré
 * (`early_late_policies.late_checkout_fee_per_hour`).
 */
final class NightCalculator
{
    /**
     * @param  string  $checkInTime   Heure d'arrivée configurée, format 'HH:MM'.
     * @param  string  $checkOutTime  Heure de départ configurée, format 'HH:MM'.
     */
    public static function count(
        CarbonImmutable $checkInDate,
        CarbonImmutable $checkOutDate,
        string $checkInTime,
        string $checkOutTime,
    ): int {
        $arrival = $checkInDate->setTimeFromTimeString($checkInTime);
        $departure = $checkOutDate->setTimeFromTimeString($checkOutTime);

        $minutes = (float) $arrival->diffInMinutes($departure, false);
        $hours = $minutes / 60.0;

        $nights = (int) ceil($hours / 24);

        return max(1, $nights);
    }
}