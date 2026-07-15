<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\ChangePasswordInput;
use App\Domain\Identity\Events\PasswordChanged;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Changes a user's password.
 *
 *   - Self-service: requires the current password.
 *   - Admin-forced: bypasses the current-password check, but the
 *     caller (controller) is responsible for authorizing the
 *     reset (policy: UserPolicy::update).
 *
 * After the change, all other active sessions for the user are
 * revoked (defense in depth — the user must re-authenticate from
 * those devices with the new password).
 */
final class ChangePasswordAction extends BaseAction
{
    public function execute(ChangePasswordInput $input): User
    {
        return $this->transaction(function () use ($input): User {
            $user = User::query()->findOrFail($input->user_id);

            if (! $input->force) {
                if (! Hash::check($input->current_password, $user->password)) {
                    throw ValidationException::withMessages([
                        'current_password' => __('auth.password'),
                    ]);
                }
            }

            $user->update([
                'password' => Hash::make($input->new_password),
            ]);

            // Revoke every other active session — the user has
            // demonstrated control of the account so we kill the
            // ghost sessions.
            UserSession::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => Carbon::now(),
                    'revoked_reason' => 'password_changed',
                    'revoked_by' => $input->actor_id,
                ]);

            $user->tokens()->delete();

            $this->emit(new PasswordChanged(
                user: $user->refresh(),
                actorId: $input->actor_id,
                forced: $input->force,
            ));

            return $user;
        });
    }
}
