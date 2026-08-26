<?php

declare(strict_types=1);

namespace App\Domain\Cash\Actions;

use App\Domain\Cash\Actions\Inputs\DeclareCashCountInput;
use App\Domain\Cash\Events\CashCountDeclared;
use App\Domain\Cash\Models\CashSession;
use App\Domain\Cash\Models\CashSessionDenomination;
use App\Domain\Support\BaseAction;

/**
 * Declare the cash count for a session (M31-4).
 *
 * Replaces the previous single `closing_actual` input. The caissier
 * enters one row per denomination; the system reconstitutes the total
 * counted cash. The session remains open — the closure step
 * (`CloseCashSessionAction`) is what computes the discrepancy and
 * applies the threshold guard.
 *
 * Idempotent on `(cash_session_id, denomination_value)` — a second
 * declaration for the same denomination overwrites the count rather
 * than appending a second row. This avoids drift when the caissier
 * re-counts after a correction.
 */
final class DeclareCashCountAction extends BaseAction
{
    public function execute(DeclareCashCountInput $input, string $actorUserId): CashSession
    {
        return $this->transaction(function () use ($input, $actorUserId): CashSession {
            /** @var CashSession $session */
            $session = CashSession::query()
                ->where('id', $input->session_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $session->isOpen()) {
                throw new \RuntimeException(
                    "Cannot declare a cash count on a {$session->status} session."
                );
            }

            foreach ($input->counts as $row) {
                CashSessionDenomination::updateOrCreate(
                    [
                        'cash_session_id' => $session->id,
                        'denomination_value' => $row['denomination_value'],
                    ],
                    [
                        'establishment_id' => $session->establishment_id,
                        'currency' => $session->establishment->currency ?? 'XAF',
                        'count' => $row['count'],
                        'notes' => $row['notes'] ?? null,
                        'declared_by_user_id' => $actorUserId,
                        'declared_at' => now(),
                    ],
                );
            }

            // Emit a single per-session event so listeners can
            // refresh their derived view of the session (Z-report,
            // dashboards).
            $this->emit(new CashCountDeclared(
                session: $session->fresh(),
                establishmentId: $session->establishment_id,
            ));

            return $session->fresh();
        });
    }
}
