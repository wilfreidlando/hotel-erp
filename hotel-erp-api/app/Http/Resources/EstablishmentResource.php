<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Establishment\Models\Establishment;

/**
 * @mixin Establishment
 */
final class EstablishmentResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Establishment $this */
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'brand_id' => $this->brand_id,
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'tax_id' => $this->tax_id,
            'country_code' => $this->country_code,
            'timezone' => $this->timezone,
            'currency' => $this->currency,
            'star_rating' => $this->star_rating,
            'category' => $this->category,
            'status' => $this->status,
            'address' => $this->address,
            'coordinates' => $this->coordinates,
            'check_in_time' => $this->check_in_time,
            'check_out_time' => $this->check_out_time,
            'is_active' => $this->isActive(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
