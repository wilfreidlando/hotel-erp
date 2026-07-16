<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Pos\Models\PosTable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property PosTable $resource
 */
final class PosTableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'establishment_id' => $this->resource->establishment_id,
            'section' => $this->resource->section,
            'number' => $this->resource->number,
            'seats' => (int) $this->resource->seats,
            'position_x' => $this->resource->position_x !== null ? (float) $this->resource->position_x : null,
            'position_y' => $this->resource->position_y !== null ? (float) $this->resource->position_y : null,
            'status' => $this->resource->status,
            'current_sale_id' => $this->resource->current_sale_id,
            'is_active' => (bool) $this->resource->is_active,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
