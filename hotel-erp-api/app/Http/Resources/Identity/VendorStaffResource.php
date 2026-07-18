<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Http\Resources\ApiResource;

/**
 * @mixin \App\Domain\Identity\Models\User
 */
final class VendorStaffResource extends ApiResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'locale' => $this->locale,
            'vendor_role' => $this->vendor_role?->value ?? null,
            'vendor_role_label' => $this->vendor_role?->label(),
            'mfa_enabled' => $this->mfa_enabled,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'last_login_ip' => $this->last_login_ip,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
