<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\UpdateUserInput;
use App\Domain\Identity\Events\UserUpdated;
use App\Domain\Identity\Models\User;
use App\Domain\Support\BaseAction;

/**
 * Updates a user's profile fields. Only the fields present in the
 * DTO are applied (PATCH semantics). Emits `UserUpdated` with the
 * diff so listeners can act on the specific change.
 */
final class UpdateUserAction extends BaseAction
{
    /**
     * @return array{user: User, changes: array<string, array{old: mixed, new: mixed}>}
     */
    public function execute(User $user, UpdateUserInput $input): array
    {
        return $this->transaction(function () use ($user, $input): array {
            $updates = [];
            $changes = [];

            if ($input->name !== null && $input->name !== $user->name) {
                $changes['name'] = ['old' => $user->name, 'new' => $input->name];
                $updates['name'] = $input->name;
            }

            if ($input->email !== null && $input->email !== $user->email) {
                $changes['email'] = ['old' => $user->email, 'new' => $input->email];
                $updates['email'] = $input->email;
            }

            if ($input->locale !== null && $input->locale !== $user->locale) {
                $changes['locale'] = ['old' => $user->locale, 'new' => $input->locale];
                $updates['locale'] = $input->locale;
            }

            if ($input->is_platform_admin !== null && $input->is_platform_admin !== $user->is_platform_admin) {
                $changes['is_platform_admin'] = [
                    'old' => $user->is_platform_admin,
                    'new' => $input->is_platform_admin,
                ];
                $updates['is_platform_admin'] = $input->is_platform_admin;
            }

            if ($input->mfa_enabled !== null && $input->mfa_enabled !== $user->mfa_enabled) {
                $changes['mfa_enabled'] = [
                    'old' => $user->mfa_enabled,
                    'new' => $input->mfa_enabled,
                ];
                $updates['mfa_enabled'] = $input->mfa_enabled;
            }

            if ($updates !== []) {
                $user->update($updates);
            }

            $this->emit(new UserUpdated(
                user: $user->refresh(),
                changes: $changes,
                actorId: $input->actor_id,
            ));

            return ['user' => $user, 'changes' => $changes];
        });
    }
}
