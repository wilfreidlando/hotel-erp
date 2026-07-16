<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Rate\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property PromoCode $resource
 */
final class PromoCodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'code' => $this->resource->code,
            'description' => $this->resource->description,
            'discount_kind' => $this->resource->discount_kind,
            'discount_value' => (string) $this->resource->discount_value,
            'currency' => $this->resource->currency,
            'min_nights' => (int) $this->resource->min_nights,
            'min_total' => $this->resource->min_total !== null ? (string) $this->resource->min_total : null,
            'valid_from' => $this->resource->valid_from?->toDateString(),
            'valid_until' => $this->resource->valid_until?->toDateString(),
            'max_uses_per_booking' => $this->resource->max_uses_per_booking,
            'max_total_uses' => $this->resource->max_total_uses,
            'current_uses' => (int) $this->resource->current_uses,
            'room_category_ids' => $this->resource->room_category_ids,
            'rate_plan_ids' => $this->resource->rate_plan_ids,
            'is_active' => (bool) $this->resource->is_active,
            'is_valid_now' => $this->resource->isValidOn(now()),
            'has_quota_left' => $this->resource->hasQuotaLeft(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
