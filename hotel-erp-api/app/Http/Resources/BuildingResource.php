<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Establishment\Models\Building;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Building
 */
final class BuildingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'code' => $this->code,
            'name' => $this->name,
            'floors_above_ground' => $this->floors_above_ground,
            'floors_below_ground' => $this->floors_below_ground,
            'total_floors' => $this->totalFloors(),
            'build_year' => $this->build_year,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}