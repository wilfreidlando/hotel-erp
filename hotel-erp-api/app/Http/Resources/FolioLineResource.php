<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Folio\Models\FolioCharge;

/**
 * Chantier 2 (23 août 2026) — première Resource pour une ligne de
 * folio (`FolioController::lines()`). `FolioCharge` (le modèle réel)
 * n'a pas de champ `kind` — le front (`FolioLine.kind`,
 * `packages/domain-types/src/folio.ts`) en attend un depuis toujours
 * pour peupler le badge de type ; dérivé ici de `source` via
 * {@see \App\Domain\Folio\Enums\FolioChargeSource::toFolioLineKind()},
 * source unique de vérité du mapping plutôt qu'un second mapping
 * dupliqué ici.
 *
 * @property FolioCharge $resource
 */
final class FolioLineResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var FolioCharge $this->resource */
        $charge = $this->resource;

        return [
            'id' => $charge->id,
            'folio_id' => $charge->folio_id,
            'kind' => $charge->source?->toFolioLineKind() ?? 'ADJUSTMENT',
            'description' => $charge->description,
            'quantity' => (float) $charge->quantity,
            'unit_price_cents' => $charge->unit_price_cents,
            'total_cents' => $charge->total_cents,
            'currency' => $charge->folio?->currency,
            'tax_id' => $charge->tax_id,
            'source_module' => $charge->source?->value,
            'source_reference' => $charge->source_reference,
            'posted_on' => $charge->occurred_at?->toDateString(),
            'posted_at' => $charge->occurred_at?->toIso8601String(),
            'occurred_at' => $charge->occurred_at?->toIso8601String(),
            'posted_by_user_id' => $charge->posted_by_user_id,
            'terminal_id' => null,
            'reverses_line_id' => null,
        ];
    }
}
