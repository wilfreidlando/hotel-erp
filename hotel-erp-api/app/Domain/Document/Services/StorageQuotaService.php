<?php

declare(strict_types=1);

namespace App\Domain\Document\Services;

use App\Domain\Document\Models\Document;
use Illuminate\Support\Facades\DB;

/**
 * Service **informatif** de calcul du quota de stockage (M39 → M7).
 *
 * Ne **bloque jamais** la création d'un document, même si le quota est
 * dépassé — décision explicite du porteur produit, 19 août 2026 :
 *
 *   « il faut un service dédié pour le calcul du stockage, on n'empêche
 *     pas la création d'un élément même si plus de stockage disponible »
 *
 * L'agrégat est calculé à la demande (pas mis en cache par défaut) et
 * exposé via `for()`. Le consommateur (M7, chantier 7) décide de
 * présenter ou non un bandeau d'alerte.
 */
final class StorageQuotaService
{
    /**
     * Agrégat du quota pour un établissement.
     */
    public function for(string $establishmentId): StorageQuota
    {
        // Documents actifs (non anonymisés) et leurs versions
        $stats = DB::table('document_versions')
            ->join('documents', 'documents.id', '=', 'document_versions.document_id')
            ->where('documents.establishment_id', $establishmentId)
            ->selectRaw('COUNT(DISTINCT documents.id) AS document_count')
            ->selectRaw('COUNT(document_versions.id) AS version_count')
            ->selectRaw('COALESCE(SUM(document_versions.size_bytes), 0) AS total_bytes')
            ->first();

        // Décomposition par catégorie
        $byCategory = DB::table('document_versions')
            ->join('documents', 'documents.id', '=', 'document_versions.document_id')
            ->join('document_categories', 'document_categories.id', '=', 'documents.category_id')
            ->where('documents.establishment_id', $establishmentId)
            ->groupBy('document_categories.code', 'document_categories.label_fr')
            ->select('document_categories.code')
            ->selectRaw('document_categories.label_fr AS label')
            ->selectRaw('COUNT(DISTINCT documents.id) AS document_count')
            ->selectRaw('COALESCE(SUM(document_versions.size_bytes), 0) AS bytes')
            ->get()
            ->map(fn ($row): array => [
                'code' => $row->code,
                'label' => $row->label,
                'document_count' => (int) $row->document_count,
                'bytes' => (int) $row->bytes,
            ])
            ->all();

        return new StorageQuota(
            establishmentId: $establishmentId,
            documentCount: (int) ($stats->document_count ?? 0),
            versionCount: (int) ($stats->version_count ?? 0),
            totalBytes: (int) ($stats->total_bytes ?? 0),
            byCategory: $byCategory,
        );
    }
}
