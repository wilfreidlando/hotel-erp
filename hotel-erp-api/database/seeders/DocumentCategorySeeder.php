<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Models\DocumentCategory;
use App\Domain\Establishment\Models\Establishment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Chantier 6 (23 août 2026) — `DocumentCategoryCode::seedable()`
 * existait déjà (M39, Lot 0), visiblement écrit pour être consommé
 * par un seeder de ce genre, mais aucun n'avait jamais été créé :
 * `document_categories` restait vide pour tout établissement.
 * Conséquence trouvée en vérifiant réellement un dépôt de pièce
 * d'identité : `StoreDocumentAction` échoue systématiquement
 * (`No query results for model [DocumentCategory]`), malgré les
 * 21 tests Pest verts des Lots 1/3/3bis — qui créent leur propre
 * catégorie via factory, sans jamais exercer le chemin réel.
 *
 * Mêmes patrons que `DefaultWarehouseSeeder` : idempotent,
 * `withoutTenancy()`, contournement RLS le temps du seed.
 */
class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
        }
        try {
            $this->seedCategories();
        } finally {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('RESET app.bypass_rls');
            }
        }
    }

    private function seedCategories(): void
    {
        Establishment::withoutTenancy()->chunk(100, function ($establishments): void {
            foreach ($establishments as $est) {
                foreach (DocumentCategoryCode::seedable() as $code) {
                    $existing = DocumentCategory::withoutTenancy()
                        ->where('establishment_id', $est->id)
                        ->where('code', $code)
                        ->first();
                    if ($existing !== null) {
                        continue;
                    }

                    DocumentCategory::withoutTenancy()->create([
                        'establishment_id' => $est->id,
                        'code' => $code,
                        ...match (DocumentCategoryCode::from($code)) {
                            // M39 §4 : PII, chiffrée, anonymisable par
                            // défaut (M39-9/M4-26), aucune durée de
                            // rétention chiffrée (D-068).
                            DocumentCategoryCode::IDENTITY_DOCUMENT => [
                                'label_fr' => "Pièce d'identité",
                                'label_en' => 'Identity document',
                                'retention_days' => null,
                                'is_anonymisable' => true,
                                'requires_signature' => false,
                                'contains_pii' => true,
                            ],
                            // Document commercial/comptable, pas de
                            // donnée personnelle — conservation liée
                            // aux obligations comptables de
                            // l'établissement, jamais anonymisable
                            // (pièce justificative).
                            DocumentCategoryCode::SUPPLIER_INVOICE => [
                                'label_fr' => 'Facture fournisseur',
                                'label_en' => 'Supplier invoice',
                                'retention_days' => null,
                                'is_anonymisable' => false,
                                'requires_signature' => false,
                                'contains_pii' => false,
                            ],
                        },
                    ]);
                }
            }
        });
    }
}
