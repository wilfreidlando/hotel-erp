<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Events\PermissionOverrideRevoked;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRolePermissionOverride;
use App\Domain\Identity\Services\PermissionChecker;
use App\Domain\Support\BaseAction;

/**
 * ADR-0032 — Révoque un override (soft — append-only).
 *
 * Le retrait devient inactif mais la ligne reste en base pour
 * l'audit. Invalide le cache du PermissionChecker.
 */
final class RevokePermissionOverrideAction extends BaseAction
{
    public function __construct(
        private readonly PermissionChecker $checker,
    ) {}

    public function execute(
        UserRolePermissionOverride $override,
        string $establishmentId,
        string $actorId,
    ): UserRolePermissionOverride {
        return $this->transaction(function () use ($override, $establishmentId, $actorId): UserRolePermissionOverride {
            $override->update([
                'revoked_at' => now(),
                'revoked_by' => $actorId,
            ]);

            $this->checker->invalidate(User::query()->find($override->user_id), $establishmentId);

            $this->emit(new PermissionOverrideRevoked(
                override: $override->fresh(),
                actor_id: $actorId,
            ));

            return $override->fresh();
        });
    }
}
