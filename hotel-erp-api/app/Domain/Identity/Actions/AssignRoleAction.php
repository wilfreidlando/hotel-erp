<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\AssignRoleInput;
use App\Domain\Identity\Events\RoleAssigned;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Services\PermissionChecker;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Assigns a role to a user on a specific establishment (idempotent).
 *
 * If the (user, role, establishment) triple already exists and
 * is not revoked, this is a no-op. If it exists but is revoked,
 * the action re-activates the row (clears `revoked_at`).
 *
 * Throws if the role or user is missing.
 */
final class AssignRoleAction extends BaseAction
{
    public function __construct(
        private readonly PermissionChecker $checker,
    ) {}

    public function execute(AssignRoleInput $input): UserRole
    {
        return $this->transaction(function () use ($input): UserRole {
            $role = Role::query()->find($input->role_id);
            if (! $role) {
                throw new RuntimeException(sprintf(
                    'Role %s does not exist.',
                    $input->role_id,
                ));
            }

            $existing = UserRole::query()
                ->where('user_id', $input->user_id)
                ->where('role_id', $input->role_id)
                ->where('establishment_id', $input->establishment_id)
                ->first();

            if ($existing) {
                $existing->update([
                    'department_id' => $input->department_id,
                    'granted_by' => $input->actor_id,
                    'granted_at' => Carbon::now(),
                    'expires_at' => $input->expires_at
                        ? Carbon::parse($input->expires_at)
                        : null,
                    'revoked_at' => null,
                    'revoked_by' => null,
                    'revoked_reason' => null,
                    'metadata' => $input->metadata,
                ]);

                $userRole = $existing->refresh();
            } else {
                $userRole = UserRole::create([
                    'user_id' => $input->user_id,
                    'role_id' => $input->role_id,
                    'establishment_id' => $input->establishment_id,
                    'department_id' => $input->department_id,
                    'granted_by' => $input->actor_id,
                    'granted_at' => Carbon::now(),
                    'expires_at' => $input->expires_at
                        ? Carbon::parse($input->expires_at)
                        : null,
                    'metadata' => $input->metadata,
                ]);
            }

            $this->checker->invalidate(User::query()->find($input->user_id), $input->establishment_id);

            $this->emit(new RoleAssigned(
                userRole: $userRole,
                actorId: $input->actor_id,
            ));

            return $userRole;
        });
    }
}
