<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Billing\Models\CreditNote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CreditNote $resource
 */
final class CreditNoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'number' => $this->resource->number,
            'establishment_id' => $this->resource->establishment_id,
            'invoice_id' => $this->resource->invoice_id,
            'reason' => $this->resource->reason,
            'status' => $this->resource->status,
            'subtotal' => (string) $this->resource->subtotal,
            'tax_total' => (string) $this->resource->tax_total,
            'total' => (string) $this->resource->total,
            'issued_at' => $this->resource->issued_at?->toIso8601String(),
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn ($l) => [
                    'id' => $l->id,
                    'invoice_line_id' => $l->invoice_line_id,
                    'description' => $l->description,
                    'quantity' => (string) $l->quantity,
                    'amount' => (string) $l->amount,
                    'tax_amount' => (string) $l->tax_amount,
                ])->all()
                : [],
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
