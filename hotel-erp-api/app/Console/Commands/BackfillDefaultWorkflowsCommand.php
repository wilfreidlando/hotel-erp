<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Configuration\Seeders\DefaultWorkflowSeeder;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Console\Command;

/**
 * Chantier 30 — rattrapage.
 *
 * `SeedDefaultWorkflowsOnEstablishmentCreated` ne seede qu'à
 * l'événement `EstablishmentCreated`, jamais rétroactivement — un
 * établissement déjà présent en base au moment où le listener a été
 * enregistré n'a jamais reçu son catalogue de workflows. Découvert
 * par vérification navigateur réelle : l'onglet Approbations,
 * pourtant fonctionnel, affichait une liste vide pour les 6
 * établissements de démonstration existants.
 *
 * Idempotent (`DefaultWorkflowSeeder` utilise `updateOrCreate` sur
 * `establishment_id`+`code`) — peut être rejouée sans risque, y
 * compris sur un établissement déjà correctement seedé.
 */
final class BackfillDefaultWorkflowsCommand extends Command
{
    protected $signature = 'workflows:backfill-defaults';

    protected $description = 'Seede le catalogue de workflows d\'approbation par défaut pour tout établissement qui n\'en dispose pas encore.';

    public function handle(DefaultWorkflowSeeder $seeder): int
    {
        $establishments = Establishment::query()->get();

        $this->info(sprintf('%d établissement(s) à traiter.', $establishments->count()));

        foreach ($establishments as $establishment) {
            $seeder->seed($establishment);
            $this->line('  ✓ '.$establishment->name);
        }

        $this->info('Terminé.');

        return self::SUCCESS;
    }
}
