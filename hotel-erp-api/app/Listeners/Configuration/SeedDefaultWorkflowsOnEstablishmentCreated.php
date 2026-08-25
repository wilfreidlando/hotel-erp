<?php

declare(strict_types=1);

namespace App\Listeners\Configuration;

use App\Domain\Configuration\Seeders\DefaultWorkflowSeeder;
use App\Domain\Establishment\Events\EstablishmentCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Chantier 30 — seed le catalogue de workflows par défaut (M33 Achats)
 * pour tout nouvel établissement. Même patron que
 * `SeedDefaultConfigurationOnEstablishmentCreated`, en écoute
 * séparée sur le même événement — un domaine de seeding par
 * responsabilité, un échec de l'un ne doit jamais empêcher l'autre.
 *
 * Idempotent — un réglage déjà ajusté par l'opérateur (seuil, rôle
 * approbateur) n'est jamais écrasé par un réappel de ce listener.
 */
final class SeedDefaultWorkflowsOnEstablishmentCreated implements ShouldQueue
{
    public function __construct(
        private readonly DefaultWorkflowSeeder $seeder,
    ) {}

    public function handle(EstablishmentCreated $event): void
    {
        try {
            $this->seeder->seed($event->establishment);
        } catch (\Throwable $e) {
            // Ne bloque jamais la création de l'établissement — un
            // établissement sans workflow par défaut peut être
            // réparé plus tard (le seeder est idempotent).
            Log::error('Failed to seed default workflows', [
                'establishment_id' => $event->establishment->id,
                'error' => $e->getMessage(),
            ]);

            report($e);
        }
    }
}
