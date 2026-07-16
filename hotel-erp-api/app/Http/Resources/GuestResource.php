<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Guest\Models\Guest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Guest $resource
 */
final class GuestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'external_id' => $this->resource->external_id,
            'first_name' => $this->resource->first_name,
            'last_name' => $this->resource->last_name,
            'full_name' => $this->resource->fullName(),
            'email' => $this->resource->email,
            'phone' => $this->resource->phone,
            'nationality' => $this->resource->nationality,
            'language' => $this->resource->language,
            'birth_date' => $this->resource->birth_date?->toDateString(),
            'vip_status' => $this->resource->vip_status,
            'is_vip' => $this->resource->isVip(),
            'blacklist_status' => $this->resource->blacklist_status,
            'is_blacklisted' => $this->resource->isBlacklisted(),
            'blacklist_reason' => $this->resource->blacklist_reason,
            'blacklist_since' => $this->resource->blacklist_since?->toIso8601String(),
            'marketing_consent' => (bool) $this->resource->marketing_consent,
            'data_processing_consent' => (bool) $this->resource->data_processing_consent,
            'consent_updated_at' => $this->resource->consent_updated_at?->toIso8601String(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
