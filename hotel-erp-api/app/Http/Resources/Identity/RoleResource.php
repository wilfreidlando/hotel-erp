<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Domain\Identity\Models\Role;
use App\Http\Resources\ApiResource;

/**
 * @mixin Role
 */
final class RoleResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Role $this */
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'is_system' => $this->is_system,
            'priority' => $this->priority,
            'metadata' => $this->metadata,
            'permissions' => $this->whenLoaded('permissions', function () {
                return $this->permissions->map(fn ($p) => [
                    'id' => $p->id,
                    'slug' => $p->slug,
                    'name' => $p->name,
                    'group' => $p->group,
                ])->all();
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
