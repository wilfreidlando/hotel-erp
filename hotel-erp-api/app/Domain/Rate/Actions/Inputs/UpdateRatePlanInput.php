<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Http\Requests\Api\V1\Rate\UpdateRatePlanRequest;

/**
 * Input DTO for updating a rate plan.
 *
 * Note: `code`, `type` and `establishment_id` are intentionally
 * immutable on a rate plan (they define the plan's commercial
 * identity) and therefore not part of this DTO.
 */
final readonly class UpdateRatePlanInput
{
    public function __construct(
        public ?string $name,
        public ?string $base_rate,
        public ?\DateTimeInterface $valid_from,
        public ?\DateTimeInterface $valid_to,
        public ?int $min_stay,
        public ?int $max_stay,
        public ?bool $closed_to_arrival,
        public ?bool $closed_to_departure,
        public ?int $min_advance_days,
        public ?int $max_advance_days,
        public ?bool $is_active,
        public string $actor_id,
        // Chantier 28 — M8-20/21/22 (D-078). `status` reste hors de ce
        // DTO — voir CreateRatePlanInput.
        public ?string $description = null,
        public ?bool $is_public = null,
        public ?bool $is_sellable_on_ota = null,
        public ?bool $includes_breakfast = null,
        public ?string $cancellation_policy_id = null,
        public ?string $guarantee_policy_id = null,
    ) {}

    public static function fromRequest(UpdateRatePlanRequest $request): self
    {
        $validFrom = $request->validated('valid_from');
        $validTo = $request->validated('valid_to');

        return new self(
            name: $request->validated('name'),
            base_rate: $request->validated('base_rate') !== null
                ? (string) $request->validated('base_rate')
                : null,
            valid_from: $validFrom !== null ? new \DateTimeImmutable((string) $validFrom) : null,
            valid_to: $validTo !== null ? new \DateTimeImmutable((string) $validTo) : null,
            min_stay: $request->validated('min_stay') !== null
                ? (int) $request->validated('min_stay')
                : null,
            max_stay: $request->validated('max_stay') !== null
                ? (int) $request->validated('max_stay')
                : null,
            closed_to_arrival: $request->has('closed_to_arrival')
                ? (bool) $request->validated('closed_to_arrival')
                : null,
            closed_to_departure: $request->has('closed_to_departure')
                ? (bool) $request->validated('closed_to_departure')
                : null,
            min_advance_days: $request->validated('min_advance_days') !== null
                ? (int) $request->validated('min_advance_days')
                : null,
            max_advance_days: $request->validated('max_advance_days') !== null
                ? (int) $request->validated('max_advance_days')
                : null,
            is_active: $request->has('is_active')
                ? (bool) $request->validated('is_active')
                : null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            description: $request->has('description') ? $request->validated('description') : null,
            is_public: $request->has('is_public') ? (bool) $request->validated('is_public') : null,
            is_sellable_on_ota: $request->has('is_sellable_on_ota') ? (bool) $request->validated('is_sellable_on_ota') : null,
            includes_breakfast: $request->has('includes_breakfast') ? (bool) $request->validated('includes_breakfast') : null,
            cancellation_policy_id: $request->has('cancellation_policy_id') ? $request->validated('cancellation_policy_id') : null,
            guarantee_policy_id: $request->has('guarantee_policy_id') ? $request->validated('guarantee_policy_id') : null,
        );
    }
}
