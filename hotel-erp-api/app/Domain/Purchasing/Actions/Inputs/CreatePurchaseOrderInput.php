<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions\Inputs;

final readonly class CreatePurchaseOrderInput
{
    public function __construct(
        public string $establishment_id,
        public string $supplier_id,
        public string $order_date,
        public ?string $expected_delivery_date = null,
        public array $lines = [],
        public ?string $notes = null,
        public ?array $delivery_address = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            supplier_id: $data['supplier_id'],
            order_date: $data['order_date'],
            expected_delivery_date: $data['expected_delivery_date'] ?? null,
            lines: $data['lines'] ?? [],
            notes: $data['notes'] ?? null,
            delivery_address: $data['delivery_address'] ?? null,
        );
    }
}
