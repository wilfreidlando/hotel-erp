<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions\Inputs;

use App\Domain\Partner\Enums\CommissionMode;
use App\Http\Requests\Api\V1\Partner\UpdatePartnerContractRequest;
use Carbon\CarbonImmutable;

final readonly class UpdatePartnerContractInput
{
    public function __construct(
        public ?string $rate_plan_id,
        public ?string $reference,
        public ?CommissionMode $commission_mode,
        public ?float $commission_rate,
        public ?CarbonImmutable $valid_from,
        public ?CarbonImmutable $valid_until,
        public ?bool $is_active,
        public ?string $notes,
        public ?string $actor_id,
    ) {}

    public static function fromRequest(UpdatePartnerContractRequest $request): self
    {
        $commissionMode = $request->validated('commission_mode');
        $validFrom = $request->validated('valid_from');
        $validUntil = $request->validated('valid_until');

        return new self(
            rate_plan_id: $request->validated('rate_plan_id'),
            reference: $request->validated('reference'),
            commission_mode: $commissionMode !== null ? CommissionMode::from((string) $commissionMode) : null,
            commission_rate: $request->validated('commission_rate') !== null
                ? (float) $request->validated('commission_rate')
                : null,
            valid_from: $validFrom !== null ? CarbonImmutable::parse((string) $validFrom) : null,
            valid_until: $validUntil !== null ? CarbonImmutable::parse((string) $validUntil) : null,
            is_active: $request->has('is_active') ? (bool) $request->validated('is_active') : null,
            notes: $request->validated('notes'),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
