<?php

declare(strict_types=1);

namespace App\Http\Resources\Establishment;

use App\Domain\Establishment\Models\Brand;
use App\Http\Resources\ApiResource;

/**
 * @mixin Brand
 */
final class BrandResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Brand $this */
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'charter' => $this->charter,
            'status' => $this->status,
            'is_active' => $this->status === 'active',
            'establishment_count' => $this->when(isset($this->establishments_count), $this->establishments_count),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
