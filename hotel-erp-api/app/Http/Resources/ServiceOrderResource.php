<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Services\Models\ServiceOrder;
use App\Domain\Services\Models\ServiceOrderLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Generic ServiceOrder resource — covers Room Service / Laundry /
 * Minibar / Spa / Conference / Events via the `source` discriminator.
 *
 * @property ServiceOrder $resource
 */
final class ServiceOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'reference' => $this->resource->reference,
            'source' => $this->resource->source,
            'folio_id' => $this->resource->folio_id,
            'reservation_id' => $this->resource->reservation_id,
            'guest_id' => $this->resource->guest_id,
            'guest_name' => $this->resource->guest_name,
            'room_id' => $this->resource->room_id,
            'room_number' => $this->resource->room_number,
            'status' => $this->resource->status,
            'priority' => $this->resource->priority,
            'channel' => $this->resource->channel,
            'subtotal' => (string) $this->resource->subtotal,
            'tax_amount' => (string) $this->resource->tax_amount,
            'total' => (string) $this->resource->total,
            'currency' => $this->resource->currency,
            'notes' => $this->resource->notes,
            'requested_for' => $this->resource->requested_for?->toIso8601String(),
            'delivered_at' => $this->resource->delivered_at?->toIso8601String(),
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn (ServiceOrderLine $l): array => [
                    'id' => $l->id,
                    'order_id' => $l->order_id,
                    'item_id' => $l->item_id,
                    'item_name' => $l->item_name,
                    'unit_price' => (string) $l->unit_price,
                    'quantity' => (string) $l->quantity,
                    'amount' => (string) $l->amount,
                    'modifiers' => $l->modifiers,
                    'notes' => $l->notes,
                    'sort_order' => (int) $l->sort_order,
                ])->all()
                : [],
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
