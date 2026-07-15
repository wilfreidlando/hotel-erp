<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Events\TerminalRevoked;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\DB;

/**
 * Revokes a terminal:
 *   - Marks the terminal status as revoked
 *   - Invalidates the Sanctum token (so the next API call fails)
 *   - Drops the PowerSync bucket (listener)
 *   - Emits the TerminalRevoked event
 *
 * Idempotent: revoking an already-revoked terminal is a no-op.
 */
final class RevokeTerminalAction extends BaseAction
{
    public function execute(Terminal $terminal, string $reason, string $actorId): Terminal
    {
        return $this->transaction(function () use ($terminal, $reason, $actorId) {
            if ($terminal->status === Terminal::STATUS_REVOKED) {
                return $terminal;
            }

            $terminal->update([
                'status' => Terminal::STATUS_REVOKED,
                'revoked_at' => now(),
                'revoked_by' => $actorId,
                'revocation_reason' => $reason,
            ]);

            // Invalidate the Sanctum token
            if ($terminal->sanctum_token_id) {
                DB::table('personal_access_tokens')
                    ->where('id', $terminal->sanctum_token_id)
                    ->delete();
            }

            $this->emit(new TerminalRevoked(
                establishment: $terminal->establishment,
                terminalId: $terminal->id,
                reason: $reason,
                actorId: $actorId,
            ));

            return $terminal;
        });
    }
}
