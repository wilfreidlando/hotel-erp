<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Http\Requests\Api\V1\Rate\CalculateRateRequest;

/**
 * Input DTO for the pricing engine. The arrival/departure dates
 * are stored as Carbon instances so the Action can do date
 * arithmetic without further parsing.
 */
final readonly class CalculateRateInput
{
    public function __construct(
        public string $rate_plan_id,
        public string $room_category_id,
        public \DateTimeInterface $arrival_date,
        public \DateTimeInterface $departure_date,
    ) {}

    public static function fromRequest(string $ratePlanId, CalculateRateRequest $request): self
    {
        return new self(
            rate_plan_id: $ratePlanId,
            room_category_id: (string) $request->validated('room_category_id'),
            arrival_date: new \DateTimeImmutable((string) $request->validated('arrival_date')),
            departure_date: new \DateTimeImmutable((string) $request->validated('departure_date')),
        );
    }
}
