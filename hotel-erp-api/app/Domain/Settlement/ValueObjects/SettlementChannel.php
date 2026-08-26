<?php

declare(strict_types=1);

namespace App\Domain\Settlement\ValueObjects;

/**
 * How a settlement reaches the money ledger.
 *
 * - `ROOM_CHARGE`: the payment lands on a guest's folio
 *   (`PostPaymentAction` updates `folios.balance_cents`). Used when a
 *   hotel resident consumes at the POS, room service, or minibar.
 * - `DIRECT`: the payment is recorded against a cash session
 *   (`kind = STANDALONE_CASH` on the `Payment` row) — for walk-ins
 *   and direct cash sales.
 * - `WALK_IN`: same money path as `DIRECT` but tracked as a separate
 *   channel for analytics (revenue_split, ticket averages).
 */
enum SettlementChannel: string
{
    case ROOM_CHARGE = 'ROOM_CHARGE';
    case DIRECT = 'DIRECT';
    case WALK_IN = 'WALK_IN';
}
