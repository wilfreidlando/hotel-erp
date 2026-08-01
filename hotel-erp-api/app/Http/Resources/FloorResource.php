<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Establishment\Models\Floor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Floor
 */
final class FloorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'building_id' => $this->building_id,
            'wing_id' => $this->wing_id,
            'level' => $this->level,
            'name' => $this->name,
            'label' => $this->label(),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}