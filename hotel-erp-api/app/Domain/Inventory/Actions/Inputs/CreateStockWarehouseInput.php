<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions\Inputs;

final readonly class CreateStockWarehouseInput
{
    public function __construct(
        public string $establishment_id,
        public string $code,
        public string $name,
        public string $kind,
        public ?string $address = null,
        public bool $is_active = true,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            code: $data['code'],
            name: $data['name'],
            kind: $data['kind'],
            address: $data['address'] ?? null,
            is_active: (bool) ($data['is_active'] ?? true),
        );
    }
}
