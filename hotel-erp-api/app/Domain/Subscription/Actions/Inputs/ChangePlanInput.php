<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions\Inputs;

use App\Http\Requests\Api\V1\Subscription\ChangePlanRequest;

final readonly class ChangePlanInput
{
    public function __construct(
        public string $subscription_id,
        public string $new_plan_id,
        public string $actor_id,
    ) {}

    public static function fromRequest(ChangePlanRequest $request): self
    {
        return new self(
            subscription_id: (string) $request->validated('subscription_id'),
            new_plan_id: (string) $request->validated('new_plan_id'),
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
