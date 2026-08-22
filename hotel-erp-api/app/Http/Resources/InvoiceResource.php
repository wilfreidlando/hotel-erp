<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Billing\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Invoice $resource
 */
final class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'number' => $this->resource->number,
            'establishment_id' => $this->resource->establishment_id,
            'customer_id' => $this->resource->customer_id,
            'customer_kind' => $this->resource->customer_kind,
            'customer_name' => $this->resource->customer_name,
            'customer_address' => $this->resource->customer_address,
            'customer_tax_id' => $this->resource->customer_tax_id,
            'folio_id' => $this->resource->folio_id,
            'reservation_id' => $this->resource->reservation_id,
            'scope' => $this->resource->scope,
            'currency' => $this->resource->currency,
            'subtotal' => (string) $this->resource->subtotal,
            'tax_total' => (string) $this->resource->tax_total,
            'rounding_adjustment' => (string) $this->resource->rounding_adjustment,
            'total' => (string) $this->resource->total,
            'paid_amount' => (string) $this->resource->paid_amount,
            'balance' => (string) $this->resource->balance,
            'status' => $this->resource->status,
            'issued_at' => $this->resource->issued_at?->toIso8601String(),
            'paid_at' => $this->resource->paid_at?->toIso8601String(),
            'due_at' => $this->resource->due_at?->toIso8601String(),
            'city_ledger_account_id' => $this->resource->city_ledger_account_id,
            'refunds_invoice_id' => $this->resource->refunds_invoice_id,
            'lines' => $this->resource->relationLoaded('lines')
                ? $this->resource->lines->map(fn ($l) => [
                    'id' => $l->id,
                    'source' => $l->source,
                    'source_id' => $l->source_id,
                    'description' => $l->description,
                    'quantity' => (string) $l->quantity,
                    'unit_price' => (string) $l->unit_price,
                    'amount' => (string) $l->amount,
                    'tax_rate' => (string) $l->tax_rate,
                    'tax_id' => $l->tax_id,
                    'tax_amount' => (string) $l->tax_amount,
                    'service_date' => $l->service_date?->toDateString(),
                ])->all()
                : [],
            'tax_lines' => $this->resource->relationLoaded('taxes')
                ? $this->resource->taxes->map(fn ($t) => [
                    'id' => $t->id,
                    'tax_id' => $t->tax_id,
                    'tax_code' => $t->tax_code,
                    'tax_label' => $t->tax_label,
                    'rate' => (string) $t->rate,
                    'base' => (string) $t->base,
                    'amount' => (string) $t->amount,
                    'is_inclusive' => (bool) $t->is_inclusive,
                ])->all()
                : [],
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
