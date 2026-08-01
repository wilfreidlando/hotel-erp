<?php

declare(strict_types=1);

namespace App\Listeners\Configuration;

use App\Domain\Configuration\Seeders\DefaultConfigurationSeeder;
use App\Domain\Establishment\Events\EstablishmentCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T11:
 *   Seeds the default configuration (currencies, taxes, policies,
 *   rate period, languages, payment methods) for every newly created
 *   establishment. Idempotent — operator-tuned values are never
 *   overwritten on subsequent activations.
 *
 * DCD Volume 2 — Module 1, Parcours 1 l. 65:
 *   "Le système valide que les champs obligatoires (devise, taxes)
 *    sont renseignés avant d'autoriser l'activation."
 */
final class SeedDefaultConfigurationOnEstablishmentCreated implements ShouldQueue
{
    public function __construct(
        private readonly DefaultConfigurationSeeder $seeder,
    ) {}

    public function handle(EstablishmentCreated $event): void
    {
        try {
            $this->seeder->seed($event->establishment);
        } catch (\Throwable $e) {
            // Don't block the activation flow if seeding fails; the
            // operator can re-run the seeder from the back-office.
            Log::error('Failed to seed default configuration', [
                'establishment_id' => $event->establishment->id,
                'error' => $e->getMessage(),
            ]);

            report($e);
        }
    }
}
