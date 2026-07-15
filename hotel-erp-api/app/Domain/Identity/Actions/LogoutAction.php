<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\LogoutInput;
use App\Domain\Identity\Events\UserLoggedOut;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;

/**
 * Logs the user out by revoking one (or all) of their sessions.
 *
 *   - If `$revoke_all_sessions` is true, every active
 *     `user_sessions` row is revoked and all of the user's
 *     Sanctum tokens are deleted.
 *   - Otherwise, only the row matching `$session_id` is revoked
 *     and only the corresponding Sanctum token is deleted.
 *
 * Emits `UserLoggedOut` after the work is done.
 */
final class LogoutAction extends BaseAction
{
    public function execute(LogoutInput $input): int
    {
        $count = 0;

        $this->transaction(function () use ($input, &$count): void {
            $user = User::query()->findOrFail($input->user_id);

            if ($input->revoke_all_sessions) {
                $sessions = UserSession::query()
                    ->where('user_id', $user->id)
                    ->whereNull('revoked_at')
                    ->get();

                foreach ($sessions as $session) {
                    $this->revokeOne($session, $input);
                    $count++;
                }

                // Wipe all Sanctum tokens for the user.
                $user->tokens()->delete();
            } else {
                $session = UserSession::query()
                    ->where('user_id', $user->id)
                    ->where('id', $input->session_id)
                    ->first();

                if ($session) {
                    $this->revokeOne($session, $input);
                    $count++;

                    if ($session->token_id !== null) {
                        $user->tokens()
                            ->where('id', $session->token_id)
                            ->delete();
                    }
                }
            }

            $this->emit(new UserLoggedOut(
                user: $user,
                sessionId: $input->session_id,
                revokedAllSessions: $input->revoke_all_sessions,
                actorId: $input->actor_id,
                reason: $input->reason,
            ));
        });

        return $count;
    }

    private function revokeOne(UserSession $session, LogoutInput $input): void
    {
        $session->update([
            'revoked_at' => Carbon::now(),
            'revoked_by' => $input->actor_id,
            'revoked_reason' => $input->reason ?? 'logout',
            'is_current' => false,
        ]);
    }
}
