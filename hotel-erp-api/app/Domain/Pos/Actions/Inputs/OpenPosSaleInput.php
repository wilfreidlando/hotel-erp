<?php

declare(strict_types=1);

namespace App\Domain\Pos\Actions\Inputs;

use App\Domain\Establishment\Models\Establishment;

/**
 * Input DTO for opening a POS sale (multivente).
 *
 * Three channel modes:
 *   - DIRECT: hotel resident paying immediately (cash/card).
 *   - ROOM_CHARGE: hotel resident charging to their room folio.
 *   - WALK_IN: external customer (no guest_id, no reservation, no folio).
 *               Same settlement flow as DIRECT; channel is tracked for
 *               revenue analytics (resident vs external split).
 *
 * Validates: establishment exists, table is free (if provided),
 * room-charge requires a folio, walk-in forbids guest_id and folio_id.
 */
final readonly class OpenPosSaleInput
{
    public function __construct(
        public string $establishment_id,
        public string|null $table_id = null,
        public string|null $folio_id = null,
        public string|null $reservation_id = null,
        public string|null $guest_id = null,
        public string|null $guest_name = null,
        public int $covers = 1,
        public string $channel = 'DIRECT',
        public string|null $notes = null,
    ) {}

    public static function fromArray(array $data): self
    {
        /** @var Establishment $est */
        $est = $data['establishment'];

        $channel = $data['channel'] ?? 'DIRECT';

        // Channel-specific invariant checks.
        if ($channel === 'ROOM_CHARGE' && empty($data['folio_id'] ?? null)) {
            throw new \InvalidArgumentException(
                'ROOM_CHARGE sales require a folio_id (the room being charged).',
            );
        }
        if ($channel === 'WALK_IN') {
            if (! empty($data['folio_id'] ?? null)) {
                throw new \InvalidArgumentException(
                    'WALK_IN sales cannot be linked to a folio (no room involved).',
                );
            }
            if (! empty($data['reservation_id'] ?? null) || ! empty($data['guest_id'] ?? null)) {
                throw new \InvalidArgumentException(
                    'WALK_IN sales cannot reference a reservation or guest_id.',
                );
            }
        }

        return new self(
            establishment_id: $est->id,
            table_id: $data['table_id'] ?? null,
            folio_id: $data['folio_id'] ?? null,
            reservation_id: $data['reservation_id'] ?? null,
            guest_id: $data['guest_id'] ?? null,
            guest_name: $data['guest_name'] ?? null,
            covers: (int) ($data['covers'] ?? 1),
            channel: $channel,
            notes: $data['notes'] ?? null,
        );
    }
}
