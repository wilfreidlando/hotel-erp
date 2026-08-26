<?php

declare(strict_types=1);

namespace App\Domain\Cash\Events;

use App\Domain\Cash\Models\CashSession;
use App\Domain\Support\DomainEvent;

/**
 * Fired when a cash-session count is declared (M31-4). Listeners may
 * use this to refresh dashboards / Z-report previews. Idempotent on
 * `(cash_session_id, denomination_value)` — see
 * `DeclareCashCountAction`.
 */
final readonly class CashCountDeclared extends DomainEvent
{
    public function __construct(
        public CashSession $session,
        string $establishmentId,
    ) {
        parent::__construct($establishmentId);
    }
}
