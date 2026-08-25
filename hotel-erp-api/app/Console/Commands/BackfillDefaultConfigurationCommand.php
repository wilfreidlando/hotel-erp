<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Configuration\Seeders\DefaultConfigurationSeeder;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Console\Command;

/**
 * Audit du 25 août 2026 (Configuration/Tarification) — rattrapage.
 *
 * `SeedDefaultConfigurationOnEstablishmentCreated` ne seede qu'à
 * l'événement `EstablishmentCreated`, jamais rétroactivement — un
 * établissement déjà présent en base au moment où le listener a été
 * enregistré n'a jamais reçu sa configuration de départ. Confirmé sur
 * les 6 établissements réels de la base de démonstration : aucun ne
 * portait de devise, taxe, politique, saison, langue ou moyen de
 * paiement propres.
 *
 * Idempotent (`DefaultConfigurationSeeder` utilise `updateOrCreate`,
 * corrigé pour utiliser `withoutTenancy()`) — peut être rejouée sans
 * risque, y compris sur un établissement déjà correctement seedé.
 */
final class BackfillDefaultConfigurationCommand extends Command
{
    protected $signature = 'configuration:backfill-defaults';

    protected $description = 'Seede la configuration de base (devise, politiques, saison, langues, moyens de paiement) pour tout établissement qui n\'en dispose pas encore.';

    public function handle(DefaultConfigurationSeeder $seeder): int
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
