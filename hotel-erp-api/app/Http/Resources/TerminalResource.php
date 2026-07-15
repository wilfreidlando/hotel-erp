<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Establishment\Models\Terminal;

/**
 * @mixin Terminal
 */
final class TerminalResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var Terminal $this */
        return [
            'id' => $this->id,
            'establishment_id' => $this->establishment_id,
            'department_id' => $this->department_id,
            'name' => $this->name,
            'type' => $this->type,
            'platform' => $this->platform,
            'app_version' => $this->app_version,
            'status' => $this->status,
            'is_active' => $this->isActive(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'revocation_reason' => $this->revocation_reason,
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'capabilities' => $this->capabilities,
        ];
    }
}
