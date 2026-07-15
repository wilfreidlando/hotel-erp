<?php

declare(strict_types=1);

namespace App\Domain\RoomCategory\Actions\Inputs;

use App\Http\Requests\Api\V1\RoomCategory\CreateUpgradeRuleRequest;

final readonly class CreateUpgradeRuleInput
{
    public function __construct(
        public string $from_category_id,
        public string $to_category_id,
        public string $surcharge_type,
        public string $surcharge_value,
        public bool $auto_propose,
        public int $priority,
        public bool $is_active,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreateUpgradeRuleRequest $request): self
    {
        return new self(
            from_category_id: (string) $request->validated('from_category_id'),
            to_category_id: (string) $request->validated('to_category_id'),
            surcharge_type: (string) $request->validated('surcharge_type'),
            surcharge_value: (string) $request->validated('surcharge_value'),
            auto_propose: (bool) $request->boolean('auto_propose', true),
            priority: (int) $request->validated('priority', 0),
            is_active: (bool) $request->boolean('is_active', true),
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
