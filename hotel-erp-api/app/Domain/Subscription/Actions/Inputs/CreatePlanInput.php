<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions\Inputs;

use App\Http\Requests\Api\V1\Subscription\CreatePlanRequest;

/**
 * Input DTO for creating a new SaaS plan.
 */
final readonly class CreatePlanInput
{
    /**
     * @param array<string,bool>|null $features
     */
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description,
        public string $billing_period,
        public string $price,
        public string $currency,
        public int $included_notifications_per_period,
        public int $included_storage_bytes,
        public int $included_users,
        public int $included_establishments,
        public string $overage_policy,
        public string $overage_unit_price,
        public ?array $features,
        public int $trial_days,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreatePlanRequest $request): self
    {
        return new self(
            code: (string) $request->validated('code'),
            name: (string) $request->validated('name'),
            description: $request->validated('description'),
            billing_period: (string) $request->validated('billing_period', 'monthly'),
            price: (string) $request->validated('price'),
            // Marché cible : XAF (D-027) — repli seulement si le
            // formulaire n'a pas transmis de devise explicite.
            currency: (string) $request->validated('currency', 'XAF'),
            included_notifications_per_period: (int) $request->validated('included_notifications_per_period', 0),
            included_storage_bytes: (int) $request->validated('included_storage_bytes', 0),
            included_users: (int) $request->validated('included_users', 0),
            included_establishments: (int) $request->validated('included_establishments', 1),
            overage_policy: (string) $request->validated('overage_policy', 'block'),
            overage_unit_price: (string) $request->validated('overage_unit_price', '0'),
            features: $request->validated('features'),
            trial_days: (int) $request->validated('trial_days', 0),
            actor_id: (string) $request->user()->getAuthIdentifier(),
        );
    }
}
