<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions\Inputs;

use Carbon\CarbonImmutable;

/**
 * Input DTO for the pricing engine quote endpoint. Mirrors the
 * fields of {@see CreateReservationInput} that drive pricing
 * (rate plan + room category + dates), stripped of guest identity.
 */
final readonly class QuoteRequestInput
{
    public function __construct(
        public string $rate_plan_id,
        public string $room_category_id,
        public CarbonImmutable $check_in_date,
        public CarbonImmutable $check_out_date,
        public int $adults,
        public int $children,
    ) {}

    /**
     * @param array<string,mixed> $row
     */
    public static function fromPayload(array $row): self
    {
        return new self(
            rate_plan_id: (string) ($row['rate_plan_id'] ?? ''),
            room_category_id: (string) ($row['room_category_id'] ?? ''),
            check_in_date: CarbonImmutable::parse((string) $row['check_in_date']),
            check_out_date: CarbonImmutable::parse((string) $row['check_out_date']),
            adults: (int) ($row['adults'] ?? 1),
            children: (int) ($row['children'] ?? 0),
        );
    }
}
