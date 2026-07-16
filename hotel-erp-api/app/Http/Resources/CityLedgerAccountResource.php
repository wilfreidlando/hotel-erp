<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Billing\Models\CityLedgerAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CityLedgerAccount $resource
 */
final class CityLedgerAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'partner_id' => $this->resource->partner_id,
            'credit_limit' => (string) $this->resource->credit_limit,
            'balance' => (string) $this->resource->balance,
            'payment_terms_days' => (int) $this->resource->payment_terms_days,
            'is_active' => (bool) $this->resource->is_active,
            'is_over_limit' => $this->resource->isOverLimit(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
