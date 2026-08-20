<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Support;

use App\Domain\Establishment\Models\Establishment;

/**
 * Résolution des heures d'arrivée / départ configurées par un
 * établissement, pour le calcul de la nuitée.
 *
 * La règle elle-même vit dans {@see NightCalculator} (pure, testable
 * sans base). Ce service ne fait que traduire un `establishment_id`
 * en heures : c'est la seule partie qui touche la base, isolée pour
 * que la règle reste testable sans interface ni réseau (règle n° 6).
 */
final class NightHoursResolver
{
    /**
     * @return array{check_in_time:string, check_out_time:string}
     */
    public function resolve(string $establishmentId): array
    {
        /** @var Establishment|null $establishment */
        $establishment = Establishment::query()->find($establishmentId);

        if ($establishment === null) {
            // Repli sur les heures par défaut de la migration —
            // un établissement n'existe pas sans ses heures (colonnes
            // non nulles avec défauts '15:00' / '11:00'), ce cas est
            // purement défensif.
            return [
                'check_in_time' => '15:00',
                'check_out_time' => '11:00',
            ];
        }

        return [
            'check_in_time' => (string) $establishment->check_in_time,
            'check_out_time' => (string) $establishment->check_out_time,
        ];
    }
}