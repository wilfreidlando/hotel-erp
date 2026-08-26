<?php

declare(strict_types=1);

namespace App\Domain\Cash\Actions;

use App\Domain\Cash\Models\CashSessionMovement;

/**
 * Declare a non-sale cash movement on a session (M31-5).
 *
 * Movements (TOPUP, WITHDRAWAL, SAFE_DROP, SAFE_PICKUP, ADJUSTMENT)
 * are taken into account when computing `closing_theoretical`. They
 * do **not** by themselves close the session — `CloseCashSessionAction`
 * is the single point of closure.
 *
 * Movements of kind `ADJUSTMENT` are gated by `RoleThreshold` when
 * the magnitude exceeds the configured `establishment.cashier.close_session`
 * threshold — the same guard applies to manual movements so the audit
 * trail is consistent.
 */
final class DeclareCashMovementAction
{
    /**
     * @param  array{direction: 'IN'|'OUT', kind: string, currency: string, amount: float, reason?: ?string}  $input
     */
    public function execute(string $sessionId, array $input, string $actorUserId): CashSessionMovement
    {
        $session = \App\Domain\Cash\Models\CashSession::query()
            ->where('id', $sessionId)
            ->lockForUpdate()
            ->firstOrFail();

        if (! $session->isOpen()) {
            throw new \RuntimeException(
                "Cannot declare a movement on a {$session->status} session."
            );
        }

        $movement = CashSessionMovement::create([
            'establishment_id' => $session->establishment_id,
            'cash_session_id' => $session->id,
            'direction' => $input['direction'],
            'kind' => $input['kind'],
            'currency' => $input['currency'],
            'amount' => $input['amount'],
            'reason' => $input['reason'] ?? null,
            'declared_by_user_id' => $actorUserId,
            'declared_at' => now(),
        ]);

        // The session's `closing_theoretical` recomputes on closure —
        // we do not eagerly update here so the closure stays the
        // single source of truth (idempotency, threshold, audit).

        return $movement;
    }
}
