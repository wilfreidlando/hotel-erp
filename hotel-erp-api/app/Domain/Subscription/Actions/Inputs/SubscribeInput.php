<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions\Inputs;

use App\Http\Requests\Api\V1\Subscription\SubscribeRequest;

final readonly class SubscribeInput
{
    public function __construct(
        public string $establishment_id,
        public string $plan_id,
        public bool $start_trial,
        public string $actor_id,
    ) {}

    public static function fromRequest(SubscribeRequest $request): self
    {
        return new self(
            establishment_id: (string) $request->validated('establishment_id'),
            plan_id: (string) $request->validated('plan_id'),
            start_trial: (bool) $request->boolean('start_trial', true),
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
