<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Accounting\Enums\AccountType;
use App\Domain\Accounting\Models\ChartOfAccount;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Seeder;

/**
 * M32 — Plan Comptable Général (PCG) seeder.
 *
 * Seeds a curated subset of the French PCG (Vol.1 §Module 32) into
 * every establishment. The seeder is idempotent (firstOrCreate) so
 * it can run safely on already-seeded databases.
 *
 * The full PCG has 500+ accounts — we seed the most-used subset for
 * a hotel:
 *   - Class 1 (Capitaux / Tier)
 *   - Class 2 (Immobilisations)
 *   - Class 4 (Tier — clients, fournisseurs, état)
 *   - Class 5 (Financier — banque, caisse)
 *   - Class 6 (Charges)
 *   - Class 7 (Produits)
 */
final class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            // Class 1 — Equity
            '101000' => 'Capital social',
            '106000' => 'Réserves',
            '120000' => 'Résultat de l\'exercice',
            // Class 2 — Fixed assets
            '213000' => 'Constructions',
            '215000' => 'Matériel et outillage',
            '218000' => 'Mobilier',
            // Class 4 — Third-party
            '401000' => 'Fournisseurs',
            '411000' => 'Clients',
            '445200' => 'État — TVA déductible',
            '445660' => 'État — TVA déductible sur autres biens et services',
            '445700' => 'État — TVA collectée',
            '447000' => 'Autres impôts et taxes',
            // Class 5 — Financial
            '512000' => 'Banque',
            '514000' => 'Chèques postaux',
            '530000' => 'Caisse',
            // Class 6 — Charges
            '601000' => 'Achats stockés — Matières premières',
            '604000' => 'Achats stockés — Marchandises',
            '606100' => 'Achats non stockés — Fournitures',
            '613000' => 'Locations',
            '622000' => 'Rémunérations du personnel',
            '624000' => 'Charges sociales',
            '625000' => 'Autres charges externes',
            '631000' => 'Impôts et taxes',
            '641000' => 'Charges de personnel — Salaires',
            // Class 7 — Produits
            '701000' => 'Ventes de produits finis',
            '706000' => 'Ventes de marchandises',
            '707000' => 'Ventes de services',
            '708500' => 'Ports et frais facturés',
        ];

        $establishments = Establishment::query()->get();
        foreach ($establishments as $est) {
            foreach ($accounts as $code => $label) {
                ChartOfAccount::query()->firstOrCreate(
                    [
                        'establishment_id' => $est->id,
                        'code' => $code,
                    ],
                    [
                        'label' => $label,
                        'type' => AccountType::fromPcgPrefix($code)->value,
                    ],
                );
            }
        }
    }
}