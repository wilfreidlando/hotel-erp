<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Folio\Models\Folio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Chantier 5, Lot 3 — cette classe n'existait pas alors que
 * `BillingController::folioSummary` la référence déjà depuis Sprint
 * B3 : chaque appel à `GET billing/folios/{id}/summary` (l'écran de
 * résumé avant check-out) levait une erreur fatale « classe introuvable ».
 *
 * @property Folio $resource
 */
final class FolioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'reservation_id' => $this->resource->reservation_id,
            'guest_id' => $this->resource->guest_id,
            'folio_type' => $this->resource->folio_type,
            'status' => $this->resource->status?->value,
            'currency' => $this->resource->currency,
            'balance_cents' => $this->resource->balance_cents,
            'opened_at' => $this->resource->opened_at?->toIso8601String(),
            'opened_by_user_id' => $this->resource->opened_by_user_id,
            'closed_at' => $this->resource->closed_at?->toIso8601String(),
            'closed_by_user_id' => $this->resource->closed_by_user_id,
            'created_offline' => $this->resource->created_offline,
            'charges' => $this->whenLoaded('charges'),
            'payments' => $this->whenLoaded('payments'),
        ];
    }
}
