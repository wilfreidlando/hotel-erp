<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions\Inputs;

use App\Domain\Pos\Models\PosItem;

/**
 * Input DTO for adding a line to a POS sale.
 *
 * The server prices from the canonical PosItem price (NOT from the
 * client) — the client never computes prices locally. Modifiers are
 * free-text ("sans gluten", "cuisson saignante", …) carried through to
 * the kitchen.
 */
final readonly class AddPosLineInput
{
    public function __construct(
        public string $sale_id,
        public string $item_id,
        public float $quantity = 1,
        /** @var string[] */
        public array $modifiers = [],
        public string|null $notes = null,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var PosItem $item */
        $item = $data['item'];

        return new self(
            sale_id: $data['sale_id'],
            item_id: $item->id,
            quantity: (float) ($data['quantity'] ?? 1),
            modifiers: $data['modifiers'] ?? [],
            notes: $data['notes'] ?? null,
        );
    }
}
