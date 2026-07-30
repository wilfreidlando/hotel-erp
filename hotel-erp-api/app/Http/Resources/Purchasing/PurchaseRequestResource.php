<?php

declare(strict_types=1);

namespace App\Http\Resources\Purchasing;

use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Purchasing\Models\PurchaseRequestLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property PurchaseRequest $resource
 */
final class PurchaseRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'number' => $this->resource->number,
            'department_id' => $this->resource->department_id,
            'status' => $this->resource->status->value,
            'requested_by' => $this->resource->requested_by,
            'approved_by' => $this->resource->approved_by,
            'approved_at' => $this->resource->approved_at?->toIso8601String(),
            'rejected_by' => $this->resource->rejected_by,
            'rejected_at' => $this->resource->rejected_at?->toIso8601String(),
            'rejection_reason' => $this->resource->rejection_reason,
            'converted_to_po_id' => $this->resource->converted_to_po_id,
            'total_estimated' => (string) $this->resource->total_estimated,
            'currency' => $this->resource->currency,
            'justification' => $this->resource->justification,
            'due_date' => $this->resource->due_date?->toDateString(),
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn (PurchaseRequestLine $l) => [
                    'id' => $l->id,
                    'stock_item_id' => $l->stock_item_id,
                    'description' => $l->description,
                    'quantity' => (string) $l->quantity,
                    'unit' => $l->unit,
                    'estimated_unit_cost' => (string) $l->estimated_unit_cost,
                    'estimated_total' => (string) $l->estimated_total,
                    'preferred_supplier_id' => $l->preferred_supplier_id,
                    'notes' => $l->notes,
                ])->all()
                : [],
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
