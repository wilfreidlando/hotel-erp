<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Http\Requests\Api\V1\Rate\SetDailyRateRequest;

/**
 * Input DTO for setting (upserting) a daily rate override.
 */
final readonly class SetDailyRateInput
{
    public function __construct(
        public string $rate_plan_id,
        public string $room_category_id,
        public \DateTimeInterface $date,
        public string $price,
        public string $currency,
        public string $actor_id,
    ) {}

    public static function fromRequest(SetDailyRateRequest $request): self
    {
        return new self(
            rate_plan_id: (string) $request->validated('rate_plan_id'),
            room_category_id: (string) $request->validated('room_category_id'),
            date: new \DateTimeImmutable((string) $request->validated('date')),
            price: (string) $request->validated('price'),
            currency: strtoupper((string) $request->validated('currency')),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
