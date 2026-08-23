<?php

declare(strict_types=1);

namespace App\Domain\Partner\Actions\Inputs;

use App\Domain\Partner\Enums\CommissionMode;
use App\Http\Requests\Api\V1\Partner\CreatePartnerContractRequest;
use Carbon\CarbonImmutable;

final readonly class CreatePartnerContractInput
{
    public function __construct(
        public string $partner_id,
        public ?string $rate_plan_id,
        public ?string $reference,
        public ?CommissionMode $commission_mode,
        public ?float $commission_rate,
        public CarbonImmutable $valid_from,
        public CarbonImmutable $valid_until,
        public bool $is_active,
        public ?string $notes,
        public ?string $actor_id,
    ) {}

    public static function fromRequest(CreatePartnerContractRequest $request, string $partnerId): self
    {
        $commissionMode = $request->validated('commission_mode');

        return new self(
            partner_id: $partnerId,
            rate_plan_id: $request->validated('rate_plan_id'),
            reference: $request->validated('reference'),
            commission_mode: $commissionMode !== null ? CommissionMode::from((string) $commissionMode) : null,
            commission_rate: $request->validated('commission_rate') !== null
                ? (float) $request->validated('commission_rate')
                : null,
            valid_from: CarbonImmutable::parse((string) $request->validated('valid_from')),
            valid_until: CarbonImmutable::parse((string) $request->validated('valid_until')),
            is_active: (bool) $request->validated('is_active', true),
            notes: $request->validated('notes'),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
