<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions\Inputs;

use App\Domain\Pos\Models\PosSale;

/**
 * Settle a POS sale (cash, card, cheque, voucher).
 *
 * Captures one or more payments (split-bill friendly: e.g. half cash
 * + half card on the same sale). Each payment posts immediately to
 * either the folio (ROOM_CHARGE) or the cash session (DIRECT, WALK_IN).
 */
final readonly class SettlePosSaleInput
{
    public function __construct(
        public string $sale_id,
        /** @var array<int, array{method: string, amount: float, provider_reference?: string|null}> */
        public array $payments,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var PosSale $sale */
        $sale = $data['sale'];

        $payments = $data['payments'] ?? [];
        if (count($payments) === 0) {
            throw new \InvalidArgumentException(
                'At least one payment is required to settle a sale.',
            );
        }

        return new self(
            sale_id: $sale->id,
            payments: array_map(static fn (array $p): array => [
                'method' => $p['method'],
                'amount' => (float) $p['amount'],
                'provider_reference' => $p['provider_reference'] ?? null,
            ], $payments),
        );
    }
}
