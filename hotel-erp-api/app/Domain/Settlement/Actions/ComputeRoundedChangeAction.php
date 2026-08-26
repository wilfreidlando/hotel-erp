<?php

declare(strict_types=1);

namespace App\Domain\Settlement\Actions;

use App\Domain\Settlement\Services\SettlementService;

/**
 * PR #4.3 / Lot 4 — compute the rounded change due for a cash sale.
 *
 * M31-8 — closing the loop on D-032 in the cashier workspace. The
 * caissier types the amount tendered; the system returns:
 *   - `rounded_total` : the (rounded) price the customer must pay
 *   - `change`        : the monetary change due (multiple of 25 XAF)
 *   - `adjustment_cents` : the rounding cents accumulated on the
 *     parent aggregate (signed; + means the cashier receives the
 *     cent, − means the customer absorbs the cent)
 *
 * Pure calculation — no side effect, no event emission. The caissier
 * workspace calls this **before** closing the session to render the
 * change on the Z-report screen.
 */
final class ComputeRoundedChangeAction
{
    public function __construct(
        private readonly SettlementService $settlement,
    ) {}

    /**
     * @return array{rounded_total: float, change: float, adjustment_cents: int}
     */
    public function execute(
        string $establishmentId,
        string $currencyCode,
        float $exactTotal,
        float $amountTendered,
    ): array {
        return $this->settlement->roundChange(
            exactTotal: $exactTotal,
            amountTendered: $amountTendered,
            establishmentId: $establishmentId,
            currencyCode: $currencyCode,
        );
    }
}
