<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions\Inputs;

/**
 * HOTFIX-CHECKLIST Sprint HF1 T4:
 *   Was expecting `item` (object); controller sends `item_id` (string).
 *   Updated to accept the actual key while validating format.
 */
final readonly class AddPosLineInput
{
    public function __construct(
        public string $sale_id,
        public string $item_id,
        public float $quantity = 1.0,
        public ?string $notes = null,
        /** @var array<int, string> */
        public array $modifiers = [],
    ) {}

    public static function fromArray(array $data): self
    {
        $saleId = $data['sale_id'] ?? null;
        $itemId = $data['item_id'] ?? null;
        if ($saleId === null || $saleId === '') {
            throw new \InvalidArgumentException('sale_id is required.');
        }
        if ($itemId === null || $itemId === '') {
            throw new \InvalidArgumentException('item_id is required.');
        }

        return new self(
            sale_id: (string) $saleId,
            item_id: (string) $itemId,
            quantity: (float) ($data['quantity'] ?? 1.0),
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
            modifiers: array_values((array) ($data['modifiers'] ?? [])),
        );
    }
}