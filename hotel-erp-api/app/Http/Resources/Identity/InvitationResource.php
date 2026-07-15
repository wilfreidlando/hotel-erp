<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Domain\Identity\Models\UserInvitation;
use App\Http\Resources\ApiResource;

/**
 * @mixin UserInvitation
 */
final class InvitationResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var UserInvitation $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'role_id' => $this->role_id,
            'role_slug' => $this->role?->slug,
            'role_name' => $this->role?->name,
            'email' => $this->email,
            'name' => $this->name,
            'invited_by' => $this->invited_by,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'accepted_by_user_id' => $this->accepted_by_user_id,
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'revoked_reason' => $this->revoked_reason,
            'locale' => $this->locale,
            'is_pending' => $this->isPending(),
            'is_accepted' => $this->isAccepted(),
            'is_revoked' => $this->isRevoked(),
            'is_expired' => $this->isExpired(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
