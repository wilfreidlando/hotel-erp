<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Configuration\Seeders\DefaultConfigurationSeeder;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seede la **configuration M6 de base** pour **tous** les établissements
 * déjà présents en base.
 *
 * Wrapper du `App\Domain\Configuration\Seeders\DefaultConfigurationSeeder`
 * (qui se déclenche normalement via le listener
 * `SeedDefaultConfigurationOnEstablishmentCreated` à la création d'un
 * établissement). Ce wrapper garantit que les établissements présents
 * avant la mise en place du listener — ou restaurés d'une sauvegarde
 * — reçoivent bien la même configuration de départ.
 *
 * Couvre, par établissement :
 *   - devise de référence (résolue depuis `establishment.currency`)
 *   - 2 taxes : TVA 19,25 % + taxe de séjour 2 %
 *   - 6 politiques : annulation, garantie, no-show, modification,
 *     early/late, enfants
 *   - 1 saison (Haute saison — ajustement +20 %)
 *   - 2 langues (fr, en)
 *   - 2 moyens de paiement (espèces, carte bancaire)
 *
 * ## Bypass du scope tenant
 *
 * `Establishment` est sous `BelongsToTenant` ; sans contexte de
 * tenant (cas normal en seeder CLI), `Establishment::query()` ne
 * renvoie que les établissements que la RLS laisse voir. C'est
 * pourquoi on **bascule le scope RLS** sur Postgres et qu'on
 * **désactive le scope tenant** côté Eloquent via
 * `Establishment::withoutTenancy()`. Mêmes patterns que
 * `DefaultConfigurationSeeder` (déjà sous `withoutTenancy()` sur
 * les `updateOrCreate`) et `DefaultWorkflowSeeder`.
 *
 * Idempotent : `DefaultConfigurationSeeder` utilise `updateOrCreate`
 * sur des clés naturelles. Réexécutable sans danger.
 */
final class ConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $bypassed = false;
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
            $bypassed = true;
        }

        try {
            /** @var DefaultConfigurationSeeder $seeder */
            $seeder = app(DefaultConfigurationSeeder::class);

            $establishments = Establishment::withoutTenancy()
                ->orderBy('name')
                ->get();

            $this->command->info(sprintf(
                '[ConfigurationSeeder] %d établissement(s) à traiter.',
                $establishments->count(),
            ));

            foreach ($establishments as $establishment) {
                $seeder->seed($establishment);
                $this->command->line('  ✓ '.$establishment->name);
            }

            $this->command->info('[ConfigurationSeeder] Terminé.');
        } finally {
            if ($bypassed) {
                DB::statement('RESET app.bypass_rls');
            }
        }
    }
}
