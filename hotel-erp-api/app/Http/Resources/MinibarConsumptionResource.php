<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Services\Models\MinibarConsumption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property MinibarConsumption $resource
 */
final class MinibarConsumptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'reservation_id' => $this->resource->reservation_id,
            'room_id' => $this->resource->room_id,
            'folio_id' => $this->resource->folio_id,
            'declared_by_user_id' => $this->resource->declared_by_user_id,
            'declared_at' => $this->resource->declared_at?->toIso8601String(),
            'total_amount' => (string) $this->resource->total_amount,
            'posted_to_folio_at' => $this->resource->posted_to_folio_at?->toIso8601String(),
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn ($l) => [
                    'id' => $l->id,
                    'inventory_item_id' => $l->inventory_item_id,
                    'product_name' => $l->product_name,
                    'quantity' => (int) $l->quantity,
                    'unit_price' => (string) $l->unit_price,
                    'amount' => (string) $l->amount,
                ])->all()
                : [],
        ];
    }
}
