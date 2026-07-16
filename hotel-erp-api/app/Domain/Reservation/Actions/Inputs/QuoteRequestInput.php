<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions\Inputs;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Input DTO for the pricing-engine quote endpoint.
 *
 * Mirrors the fields that drive pricing (rate plan + room category +
 * dates + occupancy), stripped of guest identity.
 *
 * `rate_plan_id` and `room_category_id` are optional — when omitted,
 * the pricing engine returns the best-available-rate across every
 * applicable plan × category combination. When supplied, it scopes
 * the quote to a single offer.
 */
final readonly class QuoteRequestInput
{
    public function __construct(
        public ?string $rate_plan_id,
        public ?string $room_category_id,
        public CarbonImmutable $check_in_date,
        public CarbonImmutable $check_out_date,
        public int $adults,
        public int $children,
    ) {}

    /**
     * Builds the input from a FormRequest (or any array-shaped payload).
     * The two nullable UUIDs come through as null when omitted — that
     * is the signal "search everything available" for the action.
     *
     * @param array<string,mixed> $row
     */
    public static function fromPayload(array $row): self
    {
        return new self(
            rate_plan_id: self::nullifyUuid($row['rate_plan_id'] ?? null),
            room_category_id: self::nullifyUuid($row['room_category_id'] ?? null),
            check_in_date: CarbonImmutable::parse((string) $row['check_in_date']),
            check_out_date: CarbonImmutable::parse((string) $row['check_out_date']),
            adults: (int) ($row['adults'] ?? 1),
            children: (int) ($row['children'] ?? 0),
        );
    }

    public static function fromRequest(Request $request): self
    {
        return self::fromPayload($request->validated());
    }

    /**
     * Coerce empty strings / whitespace to null so the database
     * "find by id" calls receive a proper null instead of an invalid
     * empty UUID.
     */
    private static function nullifyUuid(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $string = trim((string) $value);
        return $string === '' ? null : $string;
    }
}
