<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Domain\Identity\Models\User;
use App\Http\Resources\ApiResource;

/**
 * @mixin User
 */
final class UserResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var User $this */
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'locale' => $this->locale,
            'is_platform_admin' => $this->is_platform_admin,
            'mfa_enabled' => $this->mfa_enabled,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'last_login_ip' => $this->last_login_ip,
            'group_id' => $this->groupContextId(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'roles' => $this->whenLoaded('userRoles', function () {
                return $this->userRoles->map(fn ($ur) => [
                    'id' => $ur->id,
                    'role_id' => $ur->role_id,
                    'role_slug' => $ur->role?->slug,
                    'role_name' => $ur->role?->name,
                    'establishment_id' => $ur->establishment_id,
                    'department_id' => $ur->department_id,
                    'is_active' => $ur->isActive(),
                    'granted_at' => $ur->granted_at?->toIso8601String(),
                    'expires_at' => $ur->expires_at?->toIso8601String(),
                    'revoked_at' => $ur->revoked_at?->toIso8601String(),
                ])->all();
            }),
            'establishments' => $this->whenLoaded('establishments', function () {
                return $this->establishments->map(fn ($e) => [
                    'id' => $e->id,
                    'name' => $e->name,
                    'role' => $e->pivot->role ?? null,
                    'active' => (bool) ($e->pivot->active ?? false),
                ])->all();
            }),
        ];
    }
}
