<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Actions\Inputs;

final readonly class CreateGoodsReceiptInput
{
    public function __construct(
        public string $establishment_id,
        public string $po_id,
        public ?string $delivery_note_ref = null,
        public ?string $notes = null,
        /** @var array<int, array{po_line_id: string, warehouse_id: string, quantity_received: string, unit_cost: string, accepted?: bool, refused_qty?: string, refusal_reason?: string|null, lot_reference?: string|null, expiry_date?: string|null}> */
        public array $lines = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            po_id: $data['po_id'],
            delivery_note_ref: $data['delivery_note_ref'] ?? null,
            notes: $data['notes'] ?? null,
            lines: $data['lines'] ?? [],
        );
    }
}
