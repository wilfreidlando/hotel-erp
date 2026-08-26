<?php

declare(strict_types=1);

namespace App\Domain\Settlement\ValueObjects;

/**
 * Identifies the source aggregate being settled.
 *
 * Three sources converge through SettlementService — POS sale, Room
 * Service order, Minibar consumption. Each one carries its own event
 * (`PosSaleSettled`, `RoomServiceOrderSettled`, `MinibarConsumptionSettled`)
 * which downstream listeners (Inventory, Accounting, Notifications)
 * consume uniformly.
 *
 * `currency` is the establishment's ISO 4217 code (D-027, M6). The
 * SettlementService resolves the actual `Currency` model via
 * `Currency::resolveFor()` to pick up `decimal_places` and
 * `rounding_increment` — see D-080 §"Devise".
 */
final readonly class SettlementContext
{
    public function __construct(
        public SettlementSource $source,
        public string $sourceId,
        public string $establishmentId,
        public SettlementChannel $channel,
        public string $currency,
        public ?string $folioId = null,
        public ?string $cashSessionId = null,
        public ?string $idempotencyKey = null,
        public ?string $actorUserId = null,
    ) {}
}
