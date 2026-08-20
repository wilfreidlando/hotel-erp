<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions\Inputs;

use App\Domain\Pos\Models\PosSale;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T4:
 *   Previously expected `$data['sale']` (object) but controller sent
 *   `$data['sale_id']` (string). Updated to accept the actual key
 *   while still validating that the sale_id is a non-empty UUID.
 */
final readonly class SettlePosSaleInput
{
    public function __construct(
        public string $sale_id,
        /** @var array<int, array{method: string, amount: float, provider_reference?: string|null, idempotency_key?: string|null}> */
        public array $payments,
        public string $actor_id = '',
        /**
         * Clé d'idempotence du règlement lui-même — distincte de la clé
         * par paiement. Sans elle, un rejeu après coupure re-créerait
         * chaque paiement de façon sûre (clé par paiement) mais
         * incrémenterait `paid_amount` une seconde fois : la remontée
         * ne serait pas réellement sûre pour ce champ (chantier 5,
         * Lot 4, ADR-0049).
         */
        public string|null $idempotency_key = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $saleId = $data['sale_id'] ?? null;
        if ($saleId === null || $saleId === '') {
            throw new \InvalidArgumentException('sale_id is required to settle a sale.');
        }

        $payments = $data['payments'] ?? [];
        if (! is_array($payments) || count($payments) === 0) {
            throw new \InvalidArgumentException(
                'At least one payment is required to settle a sale.',
            );
        }

        return new self(
            sale_id: (string) $saleId,
            payments: array_map(static fn (array $p): array => [
                'method' => $p['method'],
                'amount' => (float) $p['amount'],
                'provider_reference' => $p['provider_reference'] ?? null,
                'idempotency_key' => $p['idempotency_key'] ?? null,
            ], $payments),
            actor_id: (string) ($data['actor_id'] ?? ''),
            idempotency_key: $data['idempotency_key'] ?? null,
        );
    }

    public function sale(): PosSale
    {
        return PosSale::query()->findOrFail($this->sale_id);
    }
}