<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\RevokeRoleInput;
use App\Domain\Identity\Events\RoleRevoked;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Services\PermissionChecker;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Soft-revokes a `user_roles` row. The row is kept for audit; the
 * policy layer filters out revoked rows when computing current
 * roles.
 */
final class RevokeRoleAction extends BaseAction
{
    public function __construct(
        private readonly PermissionChecker $checker,
    ) {}

    public function execute(RevokeRoleInput $input): UserRole
    {
        return $this->transaction(function () use ($input): UserRole {
            $userRole = UserRole::query()->find($input->user_role_id);

            if (! $userRole) {
                throw new RuntimeException(sprintf(
                    'UserRole %s does not exist.',
                    $input->user_role_id,
                ));
            }

            if ($userRole->revoked_at !== null) {
                // Already revoked; idempotent.
                return $userRole;
            }

            $userRole->update([
                'revoked_at' => Carbon::now(),
                'revoked_by' => $input->actor_id,
                'revoked_reason' => $input->reason,
            ]);

            $this->checker->invalidate(
                User::query()->find($userRole->user_id),
                $userRole->establishment_id ?? $userRole->group_id,
            );

            $this->emit(new RoleRevoked(
                userRole: $userRole,
                actorId: $input->actor_id,
                reason: $input->reason,
            ));

            return $userRole->refresh();
        });
    }
}
