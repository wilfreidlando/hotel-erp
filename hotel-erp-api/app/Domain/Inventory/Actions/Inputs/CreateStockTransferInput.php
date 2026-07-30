<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions\Inputs;

final readonly class CreateStockTransferInput
{
    public function __construct(
        public string $establishment_id,
        public string $source_warehouse_id,
        public string $target_warehouse_id,
        /** @var array<int, array{stock_item_id: string, quantity: string, unit_cost?: string, lot_reference?: string|null}> */
        public array $lines,
        public ?string $reason = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            source_warehouse_id: $data['source_warehouse_id'],
            target_warehouse_id: $data['target_warehouse_id'],
            lines: $data['lines'],
            reason: $data['reason'] ?? null,
        );
    }
}
