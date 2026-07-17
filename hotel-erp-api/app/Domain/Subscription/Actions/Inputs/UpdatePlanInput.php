<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Actions\Inputs;

use Illuminate\Http\Request;

/**
 * Transport DTO for updating an existing plan.
 *
 * `actor_id` is server-resolved from the Sanctum token. All fields
 * are optional — `null` means "do not change" (we never wipe a column
 * on PATCH, even with `null`).
 */
final readonly class UpdatePlanInput
{
    public function __construct(
        public string $plan_id,
        public ?string $name,
        public ?string $description,
        public ?string $status,
        public ?string $billing_period,
        public ?string $price,
        public ?string $currency,
        public ?int $included_notifications_per_period,
        public ?int $included_storage_bytes,
        public ?int $included_users,
        public ?int $included_establishments,
        public ?string $overage_policy,
        public ?string $overage_unit_price,
        public ?array $features,
        public ?int $trial_days,
        public string $actor_id,
    ) {}

    public static function fromRequest(string $planId, Request $request): self
    {
        $data = $request->validated();

        return new self(
            plan_id: $planId,
            name: $data['name'] ?? null,
            description: array_key_exists('description', $data) ? ($data['description'] ?? null) : null,
            status: $data['status'] ?? null,
            billing_period: $data['billing_period'] ?? null,
            price: $data['price'] ?? null,
            currency: $data['currency'] ?? null,
            included_notifications_per_period: $data['included_notifications_per_period'] ?? null,
            included_storage_bytes: $data['included_storage_bytes'] ?? null,
            included_users: $data['included_users'] ?? null,
            included_establishments: $data['included_establishments'] ?? null,
            overage_policy: $data['overage_policy'] ?? null,
            overage_unit_price: $data['overage_unit_price'] ?? null,
            features: $data['features'] ?? null,
            trial_days: $data['trial_days'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
