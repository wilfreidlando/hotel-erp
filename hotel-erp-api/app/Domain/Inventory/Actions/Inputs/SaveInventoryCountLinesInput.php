<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions\Inputs;

final readonly class SaveInventoryCountLinesInput
{
    public function __construct(
        public string $count_id,
        /** @var array<int, array{stock_item_id: string, counted_qty: string, justification?: string|null, lot_reference?: string|null}> */
        public array $lines,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            count_id: $data['count_id'],
            lines: $data['lines'],
        );
    }
}
