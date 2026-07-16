<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property PosSale $resource
 */
final class PosSaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'number' => $this->resource->number,
            'table_id' => $this->resource->table_id,
            'folio_id' => $this->resource->folio_id,
            'reservation_id' => $this->resource->reservation_id,
            'guest_id' => $this->resource->guest_id,
            'guest_name' => $this->resource->guest_name,
            'covers' => (int) $this->resource->covers,
            'channel' => $this->resource->channel,
            'status' => $this->resource->status,
            'server_user_id' => $this->resource->server_user_id,
            'subtotal' => (string) $this->resource->subtotal,
            'tax_total' => (string) $this->resource->tax_total,
            'total' => (string) $this->resource->total,
            'paid_amount' => (string) $this->resource->paid_amount,
            'discount_amount' => (string) $this->resource->discount_amount,
            'gratuity_amount' => (string) $this->resource->gratuity_amount,
            'tip_amount' => (string) $this->resource->tip_amount,
            'balance' => (string) $this->resource->balance,
            'currency' => $this->resource->currency,
            'opened_at' => $this->resource->opened_at?->toIso8601String(),
            'closed_at' => $this->resource->closed_at?->toIso8601String(),
            'notes' => $this->resource->notes,
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn (PosSaleLine $l): array => $this->lineToArray($l))->all()
                : [],
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }

    private function lineToArray(PosSaleLine $l): array
    {
        return [
            'id' => $l->id,
            'sale_id' => $l->sale_id,
            'item_id' => $l->item_id,
            'item_name' => $l->item_name,
            'item_sku' => $l->item_sku,
            'station' => $l->station,
            'quantity' => (string) $l->quantity,
            'unit_price' => (string) $l->unit_price,
            'amount' => (string) $l->amount,
            'tax_rate' => (string) $l->tax_rate,
            'tax_id' => $l->tax_id,
            'tax_amount' => (string) $l->tax_amount,
            'discount_amount' => (string) $l->discount_amount,
            'modifiers' => $l->modifiers,
            'notes' => $l->notes,
            'status' => $l->status,
            'voided_reason' => $l->voided_reason,
            'sent_at' => $l->sent_at?->toIso8601String(),
            'prepared_at' => $l->prepared_at?->toIso8601String(),
            'served_at' => $l->served_at?->toIso8601String(),
            'voided_at' => $l->voided_at?->toIso8601String(),
        ];
    }
}
