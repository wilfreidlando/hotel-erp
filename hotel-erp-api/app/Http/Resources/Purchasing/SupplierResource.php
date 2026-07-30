<?php

declare(strict_types=1);

namespace App\Http\Resources\Purchasing;

use App\Domain\Purchasing\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Supplier $resource
 */
final class SupplierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'code' => $this->resource->code,
            'name' => $this->resource->name,
            'legal_name' => $this->resource->legal_name,
            'tax_id' => $this->resource->tax_id,
            'contact_name' => $this->resource->contact_name,
            'email' => $this->resource->email,
            'phone' => $this->resource->phone,
            'address' => $this->resource->address,
            'payment_terms_days' => (int) $this->resource->payment_terms_days,
            'currency' => $this->resource->currency,
            'preferred_language' => $this->resource->preferred_language,
            'is_active' => (bool) $this->resource->is_active,
            'notes' => $this->resource->notes,
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
