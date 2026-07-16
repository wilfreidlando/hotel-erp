<?php

declare(strict_types=1);

namespace App\Domain\Services\Actions\Inputs;

use App\Domain\Establishment\Models\Establishment;

final readonly class DeclareMinibarConsumptionInput
{
    public function __construct(
        public string $establishment_id,
        public string $room_id,
        /** @var array<int, array{inventory_item_id: string, quantity: int}> */
        public array $items,
        public string|null $reservation_id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var Establishment $est */
        $est = $data['establishment'];

        $items = $data['items'] ?? [];
        if (count($items) === 0) {
            throw new \InvalidArgumentException('At least one consumed item is required.');
        }

        return new self(
            establishment_id: $est->id,
            room_id: $data['room_id'],
            items: array_map(static fn (array $i): array => [
                'inventory_item_id' => $i['inventory_item_id'],
                'quantity' => (int) $i['quantity'],
            ], $items),
            reservation_id: $data['reservation_id'] ?? null,
        );
    }
}
