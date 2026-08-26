<?php

declare(strict_types=1);

namespace App\Domain\Settlement\ValueObjects;

/**
 * A single payment line within a settlement.
 *
 * `method` is a snake_case code from the M6 `payment_methods` catalogue
 * (e.g. `cash`, `card`, `mobile_money`, `bank_transfer`, `check`,
 * `voucher`, `corporate`). The SettlementService validates that the
 * code is `is_active = true` for the target establishment before any
 * money is written — see `PaymentMethodRule::assertActive()` and
 * ADR-0062 §3.
 *
 * `amount` is a float in the establishment's base currency. It is
 * rounded to the nearest multiple of `rounding_increment` (D-032) by
 * the SettlementService before being persisted, producing an explicit
 * `rounding_adjustment` line on the parent aggregate.
 */
final readonly class PaymentLine
{
    public function __construct(
        public string $method,
        public float $amount,
        public ?string $idempotencyKey = null,
        public ?string $providerReference = null,
        public ?string $cardBrand = null,
        public ?string $cardLast4 = null,
        public ?string $notes = null,
    ) {}

    public function withAmount(float $amount): self
    {
        return new self(
            method: $this->method,
            amount: $amount,
            idempotencyKey: $this->idempotencyKey,
            providerReference: $this->providerReference,
            cardBrand: $this->cardBrand,
            cardLast4: $this->cardLast4,
            notes: $this->notes,
        );
    }
}
