<?php

declare(strict_types=1);

namespace App\Http\Resources\Establishment;

use App\Domain\Establishment\Models\Department;
use App\Http\Resources\ApiResource;

/**
 * @mixin Department
 */
final class DepartmentResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Department $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'code' => $this->code,
            'name' => $this->name,
            'color' => $this->color,
            'is_operational' => (bool) $this->is_operational,
            'settings' => $this->settings,
            'terminal_count' => $this->when(isset($this->terminals_count), $this->terminals_count),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
