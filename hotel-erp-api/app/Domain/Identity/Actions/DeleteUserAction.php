<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\DeleteUserInput;
use App\Domain\Identity\Events\UserDeleted;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a user (soft or hard).
 *
 *   - Soft delete: marks `deleted_at` and revokes all active
 *     sessions / Sanctum tokens. Reversible.
 *   - Hard delete: anonymizes email, clears the password and
 *     sensitive columns, then `forceDelete()`s the row.
 *     Reserved for RGPD (right to be forgotten). Cannot be undone.
 *
 * The hard-delete path keeps `audit_logs` rows intact (audit
 * references are FK-agnostic — we keep the user_id even if the
 * user row is gone).
 */
final class DeleteUserAction extends BaseAction
{
    public function execute(DeleteUserInput $input): User
    {
        return $this->transaction(function () use ($input): User {
            $user = User::query()->withTrashed()->findOrFail($input->user_id);

            $email = $user->email;

            // Revoke active sessions and Sanctum tokens first so
            // a freshly-deleted user cannot be authenticated as a
            // ghost in the same request.
            UserSession::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'revoked_reason' => 'user_deleted',
                    'revoked_by' => $input->actor_id,
                ]);

            $user->tokens()->delete();

            if ($input->hard_delete) {
                $user->forceFill([
                    'email' => 'deleted+' . $user->id . '@invalid.local',
                    'name' => '[deleted user]',
                    'password' => bin2hex(random_bytes(32)),
                    'remember_token' => null,
                    'mfa_secret' => null,
                ])->saveQuietly();

                $user->forceDelete();
            } else {
                $user->delete();
            }

            $this->emit(new UserDeleted(
                userId: $user->id,
                actorId: $input->actor_id,
                email: $email,
                hardDelete: $input->hard_delete,
            ));

            return $user;
        });
    }
}
