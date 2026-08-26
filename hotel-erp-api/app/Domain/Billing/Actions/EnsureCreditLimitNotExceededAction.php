<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Exceptions\CreditLimitExceededException;
use App\Domain\Billing\Models\CityLedgerAccount;
use App\Domain\Support\BaseAction;

/**
 * ADR-0063 / M12-12 — « un compte débiteur ne peut dépasser sa limite
 * de crédit sans validation de la direction financière ».
 *
 * Called right before a folio's charges are attached to a city
 * ledger account (billed to the company) — the moment the debt is
 * actually incurred. Same three-outcome shape as
 * {@see \App\Domain\Reservation\Actions\EnsureGuestNotBlacklistedAction}:
 *   - Under the limit → no-op, returns `null`.
 *   - Over the limit, no override reason → throws.
 *   - Over the limit, an override reason IS supplied → returns the
 *     derogation trace for the caller to persist.
 *
 * Who is allowed to supply an override reason is enforced upstream,
 * in `CheckOutRequest::authorize()` (RoleThreshold
 * `waive_credit_limit`, repli `finance_director`/`director`) — this
 * Action does not re-check roles.
 */
final class EnsureCreditLimitNotExceededAction extends BaseAction
{
    /**
     * @return array{overridden_by_user_id: string, reason: string, overridden_at: \Illuminate\Support\Carbon}|null
     */
    public function execute(
        CityLedgerAccount $account,
        string $additionalAmount,
        string $actorId,
        ?string $overrideReason = null,
    ): ?array {
        $projectedBalance = bcadd((string) $account->balance, $additionalAmount, 2);

        if (bccomp($projectedBalance, (string) $account->credit_limit, 2) <= 0) {
            return null;
        }

        $reason = is_string($overrideReason) ? trim($overrideReason) : '';

        if ($reason === '') {
            throw new CreditLimitExceededException(
                cityLedgerAccountId: $account->id,
                currentBalance: (string) $account->balance,
                creditLimit: (string) $account->credit_limit,
                attemptedAmount: $additionalAmount,
            );
        }

        return [
            'overridden_by_user_id' => $actorId,
            'reason' => $reason,
            'overridden_at' => now(),
        ];
    }
}
