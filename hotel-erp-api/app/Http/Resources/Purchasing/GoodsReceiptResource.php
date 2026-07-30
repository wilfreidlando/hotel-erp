<?php

declare(strict_types=1);

namespace App\Http\Resources\Purchasing;

use App\Domain\Purchasing\Models\GoodsReceipt;
use App\Domain\Purchasing\Models\GoodsReceiptLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property GoodsReceipt $resource
 */
final class GoodsReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'po_id' => $this->resource->po_id,
            'receipt_number' => $this->resource->receipt_number,
            'status' => $this->resource->status->value,
            'received_by' => $this->resource->received_by,
            'received_at' => $this->resource->received_at?->toIso8601String(),
            'delivery_note_ref' => $this->resource->delivery_note_ref,
            'subtotal' => (string) $this->resource->subtotal,
            'tax_total' => (string) $this->resource->tax_total,
            'total' => (string) $this->resource->total,
            'notes' => $this->resource->notes,
            'validated_by' => $this->resource->validated_by,
            'validated_at' => $this->resource->validated_at?->toIso8601String(),
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn (GoodsReceiptLine $l) => [
                    'id' => $l->id,
                    'po_line_id' => $l->po_line_id,
                    'stock_item_id' => $l->stock_item_id,
                    'warehouse_id' => $l->warehouse_id,
                    'quantity_received' => (string) $l->quantity_received,
                    'unit_cost' => (string) $l->unit_cost,
                    'line_total' => (string) $l->line_total,
                    'accepted' => (bool) $l->accepted,
                    'refused_qty' => (string) $l->refused_qty,
                    'refusal_reason' => $l->refusal_reason,
                    'lot_reference' => $l->lot_reference,
                    'expiry_date' => $l->expiry_date?->toDateString(),
                ])->all()
                : [],
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
