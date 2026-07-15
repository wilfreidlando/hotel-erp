<?php

declare(strict_types=1);

namespace App\Http\Resources\Establishment;

use App\Domain\Establishment\Models\UserEstablishment;
use App\Http\Resources\ApiResource;

/**
 * @mixin UserEstablishment
 */
final class UserEstablishmentResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var UserEstablishment $this */
        return [
            'user_id' => $this->user_id,
            'establishment_id' => $this->establishment_id,
            'role' => $this->role,
            'department_id' => $this->department_id,
            'active' => (bool) $this->active,
            'joined_at' => $this->joined_at?->toIso8601String(),
            'left_at' => $this->left_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
