<?php

declare(strict_types=1);

namespace App\Domain\Services\Actions\Inputs;

use App\Domain\Establishment\Models\Establishment;

final readonly class CreateRoomServiceOrderInput
{
    public function __construct(
        public string $establishment_id,
        /** @var array<int, array{item_id: string, quantity: float, modifiers?: string[], notes?: string|null}> */
        public array $lines,
        public string|null $reservation_id = null,
        public string|null $guest_id = null,
        public string|null $guest_name = null,
        public string|null $room_id = null,
        public string|null $room_number = null,
        public string $priority = 'NORMAL',
        public string $channel = 'STAFF',
        public string|null $requested_for = null,
        public string|null $notes = null,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var Establishment $est */
        $est = $data['establishment'];

        $lines = $data['lines'] ?? [];
        if (count($lines) === 0) {
            throw new \InvalidArgumentException('At least one line is required.');
        }

        return new self(
            establishment_id: $est->id,
            lines: array_map(static fn (array $l): array => [
                'item_id' => $l['item_id'],
                'quantity' => (float) ($l['quantity'] ?? 1),
                'modifiers' => $l['modifiers'] ?? [],
                'notes' => $l['notes'] ?? null,
            ], $lines),
            reservation_id: $data['reservation_id'] ?? null,
            guest_id: $data['guest_id'] ?? null,
            guest_name: $data['guest_name'] ?? null,
            room_id: $data['room_id'] ?? null,
            room_number: $data['room_number'] ?? null,
            priority: $data['priority'] ?? 'NORMAL',
            channel: $data['channel'] ?? 'STAFF',
            requested_for: $data['requested_for'] ?? null,
            notes: $data['notes'] ?? null,
        );
    }
}
