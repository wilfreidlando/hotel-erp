<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Billing\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Payment $resource
 */
final class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'folio_id' => $this->resource->folio_id,
            'invoice_id' => $this->resource->invoice_id,
            'method' => $this->resource->method,
            'status' => $this->resource->status,
            'kind' => $this->resource->kind,
            'amount' => (string) $this->resource->amount,
            'currency' => $this->resource->currency,
            'provider_reference' => $this->resource->provider_reference,
            'card_brand' => $this->resource->card_brand,
            'card_last4' => $this->resource->card_last4,
            'split_invoice_id' => $this->resource->split_invoice_id,
            'received_by_user_id' => $this->resource->received_by_user_id,
            'received_at' => $this->resource->received_at?->toIso8601String(),
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
