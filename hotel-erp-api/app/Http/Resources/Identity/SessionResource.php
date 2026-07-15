<?php

declare(strict_types=1);

namespace App\Http\Resources\Identity;

use App\Domain\Identity\Models\UserSession;
use App\Http\Resources\ApiResource;

/**
 * @mixin UserSession
 */
final class SessionResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var UserSession $this */
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'token_id' => $this->token_id,
            'establishment_id' => $this->establishment_id,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'device_name' => $this->device_name,
            'platform' => $this->platform,
            'browser' => $this->browser,
            'is_current' => $this->is_current,
            'is_revoked' => $this->isRevoked(),
            'is_active' => $this->isActive(),
            'login_at' => $this->login_at?->toIso8601String(),
            'last_activity_at' => $this->last_activity_at?->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'revoked_reason' => $this->revoked_reason,
        ];
    }
}
