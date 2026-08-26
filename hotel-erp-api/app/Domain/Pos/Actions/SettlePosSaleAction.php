<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions;

use App\Domain\Pos\Actions\Inputs\SettlePosSaleInput;
use App\Domain\Pos\Models\PosSale;

/**
 * @deprecated since 25 August 2026 — relocated to
 *             {@see \App\Domain\Settlement\Actions\SettlePosSaleAction}
 *             as part of ADR-0062 (settlement service refonte). This
 *             class is kept as a temporary façade so existing tests,
 *             imports, and the `PosController::settle` caller continue
 *             to resolve. The façade will be removed once PR #1.3
 *             (route migration) lands and the controller is updated to
 *             inject the new action directly.
 *
 *             The behaviour changes progressively across PR #1.1 → #1.3:
 *             currency resolution now goes through M6 `Currency::resolveFor()`
 *             (no more hardcoded `'EUR'` fallback), payment-method
 *             validation now goes through `PaymentMethodRule` (M6-É9
 *             closed for the POS settle path), and PR #1.2 will wire
 *             `PostPaymentAction` so ROOM_CHARGE actually decrements
 *             `folios.balance_cents` (closes F1).
 */
final class SettlePosSaleAction
{
    public function __construct(
        private readonly \App\Domain\Settlement\Actions\SettlePosSaleAction $delegate,
    ) {}

    public function execute(SettlePosSaleInput $input, string $actorUserId): PosSale
    {
        return $this->delegate->execute($input, $actorUserId);
    }
}
