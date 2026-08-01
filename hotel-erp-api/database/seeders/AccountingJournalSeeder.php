<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Accounting\Enums\JournalType;
use App\Domain\Accounting\Models\AccountingJournal;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Seeder;

/**
 * M32 — Accounting journals seeder.
 *
 * One row per standard journal per establishment:
 *   - VE  : Ventes (sales invoices)
 *   - AC  : Achats (purchase invoices)
 *   - BA  : Banque (bank movements)
 *   - CA  : Caisse (cash movements)
 *   - OD  : Opérations diverses (manual adjustments)
 */
final class AccountingJournalSeeder extends Seeder
{
    public function run(): void
    {
        $journals = [
            'VE' => ['Sales', JournalType::SALES],
            'AC' => ['Purchases', JournalType::PURCHASES],
            'BA' => ['Bank', JournalType::BANK],
            'CA' => ['Cash', JournalType::CASH],
            'OD' => ['Miscellaneous', JournalType::OD],
        ];

        foreach (Establishment::query()->get() as $est) {
            foreach ($journals as $code => [$label, $type]) {
                AccountingJournal::query()->firstOrCreate(
                    [
                        'establishment_id' => $est->id,
                        'code' => $code,
                    ],
                    [
                        'label' => $label,
                        'type' => $type->value,
                    ],
                );
            }
        }
    }
}