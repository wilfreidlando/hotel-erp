<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use RuntimeException;

/**
 * ADR-0063 / M12-12 — un compte débiteur ne peut dépasser sa limite
 * de crédit sans validation de la direction financière.
 */
final class CreditLimitExceededException extends RuntimeException
{
    public function __construct(
        public readonly string $cityLedgerAccountId,
        public readonly string $currentBalance,
        public readonly string $creditLimit,
        public readonly string $attemptedAmount,
    ) {
        parent::__construct(sprintf(
            "City ledger account '%s' would exceed its credit limit (%s + %s > %s) — "
            .'a director or finance director must supply a traced override reason.',
            $cityLedgerAccountId,
            $currentBalance,
            $attemptedAmount,
            $creditLimit,
        ));
    }
}
