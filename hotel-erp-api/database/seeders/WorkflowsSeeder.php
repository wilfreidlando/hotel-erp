<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Configuration\Seeders\DefaultWorkflowSeeder;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seede les **workflows d'approbation par défaut** pour **tous** les
 * établissements déjà présents en base.
 *
 * Wrapper du `App\Domain\Configuration\Seeders\DefaultWorkflowSeeder`
 * (déclenché normalement par le listener
 * `SeedDefaultWorkflowsOnEstablishmentCreated` à la création d'un
 * établissement).
 *
 * Couvre, par établissement, 3 workflows Achats (D-080) :
 *   - `purchase_request.submitted` (chef de service)
 *   - `purchase_request.submitted` + seuil >= 250 000 XAF (chef de
 *     service puis direction)
 *   - `supplier_invoice.disputed` (direction financière)
 *
 * Idempotent : `DefaultWorkflowSeeder` utilise `withoutTenancy()` +
 * `updateOrCreate` sur la clé `(establishment_id, code)`. Réexécutable.
 */
final class WorkflowsSeeder extends Seeder
{
    public function run(): void
    {
        $bypassed = false;
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
            $bypassed = true;
        }

        try {
            /** @var DefaultWorkflowSeeder $seeder */
            $seeder = app(DefaultWorkflowSeeder::class);

            $establishments = Establishment::withoutTenancy()
                ->orderBy('name')
                ->get();

            $this->command->info(sprintf(
                '[WorkflowsSeeder] %d établissement(s) à traiter.',
                $establishments->count(),
            ));

            foreach ($establishments as $establishment) {
                $seeder->seed($establishment);
                $this->command->line('  ✓ '.$establishment->name);
            }

            $this->command->info('[WorkflowsSeeder] Terminé.');
        } finally {
            if ($bypassed) {
                DB::statement('RESET app.bypass_rls');
            }
        }
    }
}
