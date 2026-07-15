<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Actions\Inputs\RevokeSessionInput;
use App\Domain\Identity\Events\UserSessionRevoked;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Revokes a single `user_sessions` row and the underlying Sanctum
 * token (if any). Emits `UserSessionRevoked` so the audit log
 * captures the action.
 */
final class RevokeSessionAction extends BaseAction
{
    public function execute(RevokeSessionInput $input): UserSession
    {
        return $this->transaction(function () use ($input): UserSession {
            $session = UserSession::query()->find($input->session_id);

            if (! $session) {
                throw new RuntimeException(sprintf(
                    'UserSession %s does not exist.',
                    $input->session_id,
                ));
            }

            if ($session->isRevoked()) {
                // Already revoked — idempotent.
                return $session;
            }

            $session->update([
                'revoked_at' => Carbon::now(),
                'revoked_by' => $input->actor_id,
                'revoked_reason' => $input->reason,
                'is_current' => false,
            ]);

            if ($session->token_id !== null) {
                $session->user?->tokens()
                    ->where('id', $session->token_id)
                    ->delete();
            }

            $this->emit(new UserSessionRevoked(
                session: $session->refresh(),
                actorId: $input->actor_id,
                reason: $input->reason,
            ));

            return $session->refresh();
        });
    }
}
