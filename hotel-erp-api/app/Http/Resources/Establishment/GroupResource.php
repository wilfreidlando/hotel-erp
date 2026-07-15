<?php

declare(strict_types=1);

namespace App\Http\Resources\Establishment;

use App\Domain\Establishment\Models\Group;
use App\Http\Resources\ApiResource;

/**
 * @mixin Group
 */
final class GroupResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Group $this */
        return [
            'id' => $this->id,
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'tax_id' => $this->tax_id,
            'country_code' => $this->country_code,
            'status' => $this->status,
            'settings' => $this->settings,
            'brand_count' => $this->when(isset($this->brands_count), $this->brands_count),
            'establishment_count' => $this->when(isset($this->establishments_count), $this->establishments_count),
            'brands' => BrandResource::collection($this->whenLoaded('brands')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
