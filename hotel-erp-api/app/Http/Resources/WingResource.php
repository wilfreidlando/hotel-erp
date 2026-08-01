<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Establishment\Models\Wing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Wing
 */
final class WingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'building_id' => $this->building_id,
            'code' => $this->code,
            'name' => $this->name,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}