<?php

declare(strict_types=1);

namespace App\Http\Resources\Purchasing;

use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Purchasing\Models\PurchaseOrderLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property PurchaseOrder $resource
 */
final class PurchaseOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'supplier_id' => $this->resource->supplier_id,
            'request_id' => $this->resource->request_id,
            'number' => $this->resource->number,
            'supplier_reference' => $this->resource->supplier_reference,
            'status' => $this->resource->status->value,
            'order_date' => $this->resource->order_date?->toDateString(),
            'expected_delivery_date' => $this->resource->expected_delivery_date?->toDateString(),
            'subtotal' => (string) $this->resource->subtotal,
            'tax_total' => (string) $this->resource->tax_total,
            'total' => (string) $this->resource->total,
            'currency' => $this->resource->currency,
            'payment_terms_days' => (int) $this->resource->payment_terms_days,
            'delivery_address' => $this->resource->delivery_address,
            'notes' => $this->resource->notes,
            'sent_at' => $this->resource->sent_at?->toIso8601String(),
            'approved_by' => $this->resource->approved_by,
            'approved_at' => $this->resource->approved_at?->toIso8601String(),
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn (PurchaseOrderLine $l) => [
                    'id' => $l->id,
                    'stock_item_id' => $l->stock_item_id,
                    'description' => $l->description,
                    'quantity_ordered' => (string) $l->quantity_ordered,
                    'quantity_received' => (string) $l->quantity_received,
                    'unit' => $l->unit,
                    'unit_cost' => (string) $l->unit_cost,
                    'tax_rate' => (string) $l->tax_rate,
                    'line_total' => (string) $l->line_total,
                ])->all()
                : [],
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
