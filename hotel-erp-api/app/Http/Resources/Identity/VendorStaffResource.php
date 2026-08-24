<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Domain\Identity\Models\UserRole;
use App\Http\Resources\ApiResource;

/**
 * @mixin \App\Domain\Identity\Models\User
 */
final class VendorStaffResource extends ApiResource
{
    public function toArray($request): array
    {
        // SA-É13 : un membre peut désormais détenir un rôle
        // personnalisé plateforme au lieu d'un `vendor_role` catalogue
        // — `vendor_role` reste NULL dans ce cas (colonne legacy,
        // ADR-0037 §3.1), donc on résout le rattachement RBAC réel
        // pour toujours exposer un nom de rôle lisible.
        $platformRole = UserRole::query()
            ->where('user_id', $this->id)
            ->whereNull('group_id')
            ->whereNull('establishment_id')
            ->whereNull('revoked_at')
            ->with('role')
            ->first()
            ?->role;

        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'locale' => $this->locale,
            'vendor_role' => $this->vendor_role?->value ?? null,
            'vendor_role_label' => $this->vendor_role?->label(),
            'platform_role' => $platformRole === null ? null : [
                'id' => $platformRole->id,
                'slug' => $platformRole->slug,
                'name' => $platformRole->name,
                'is_custom' => $platformRole->is_custom,
            ],
            'mfa_enabled' => $this->mfa_enabled,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'last_login_ip' => $this->last_login_ip,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
