<?php

declare(strict_types=1);

namespace App\Http\Resources\Purchasing;

use App\Domain\Purchasing\Models\SupplierInvoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SupplierInvoice $resource
 */
final class SupplierInvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'supplier_id' => $this->resource->supplier_id,
            'po_id' => $this->resource->po_id,
            'invoice_number' => $this->resource->invoice_number,
            'invoice_date' => $this->resource->invoice_date?->toDateString(),
            'due_date' => $this->resource->due_date?->toDateString(),
            'subtotal' => (string) $this->resource->subtotal,
            'tax_total' => (string) $this->resource->tax_total,
            'total' => (string) $this->resource->total,
            'currency' => $this->resource->currency,
            'status' => $this->resource->status->value,
            'matched_at' => $this->resource->matched_at?->toIso8601String(),
            'matched_by' => $this->resource->matched_by,
            'match_variances' => $this->resource->match_variances,
            'approved_by' => $this->resource->approved_by,
            'approved_at' => $this->resource->approved_at?->toIso8601String(),
            'paid_at' => $this->resource->paid_at?->toIso8601String(),
            'dispute_reason' => $this->resource->dispute_reason,
            'document_id' => $this->resource->document_id,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
