<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Domain\Identity\Models\Permission;
use App\Http\Resources\ApiResource;

/**
 * @mixin Permission
 */
final class PermissionResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Permission $this */
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'group' => $this->group,
            'description' => $this->description,
            'is_system' => $this->is_system,
        ];
    }
}
