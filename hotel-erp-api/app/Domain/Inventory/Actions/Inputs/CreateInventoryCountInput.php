<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions\Inputs;

final readonly class CreateInventoryCountInput
{
    public function __construct(
        public string $establishment_id,
        public string $warehouse_id,
        public ?string $notes = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            warehouse_id: $data['warehouse_id'],
            notes: $data['notes'] ?? null,
        );
    }
}
