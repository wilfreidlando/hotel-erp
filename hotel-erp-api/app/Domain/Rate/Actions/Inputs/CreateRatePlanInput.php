<?php

declare(strict_types=1);

namespace App\Domain\Rate\Actions\Inputs;

use App\Http\Requests\Api\V1\Rate\CreateRatePlanRequest;

/**
 * Input DTO for creating a rate plan.
 *
 * The DTO is the single point where the HTTP request shape meets
 * the domain model. Controllers validate the request, then call
 * `fromRequest()` to materialise this immutable record that the
 * Action can consume without any HTTP coupling.
 */
final readonly class CreateRatePlanInput
{
    /**
     * @param array<int,string> $room_category_ids
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $type,
        public string $base_rate,
        public string $currency,
        public ?\DateTimeInterface $valid_from,
        public ?\DateTimeInterface $valid_to,
        public ?int $min_stay,
        public ?int $max_stay,
        public bool $closed_to_arrival,
        public bool $closed_to_departure,
        public ?int $min_advance_days,
        public ?int $max_advance_days,
        public array $room_category_ids,
        public string $actor_id,
        // Chantier 28 — M8-20/21/22 (D-078) : champs réels, ajoutés
        // par une migration du 16 juillet 2026 jamais raccordée
        // jusqu'ici (M8-É10). `status` n'en fait volontairement pas
        // partie — un tarif naît toujours en brouillon
        // (`CreateRatePlanAction`), seule `PublishRatePlanAction` le
        // fait passer à `active`.
        public ?string $description = null,
        public bool $is_public = true,
        public bool $is_sellable_on_ota = true,
        public bool $includes_breakfast = false,
        public ?string $cancellation_policy_id = null,
        public ?string $guarantee_policy_id = null,
    ) {}

    public static function fromRequest(CreateRatePlanRequest $request): self
    {
        $validFrom = $request->validated('valid_from');
        $validTo = $request->validated('valid_to');

        return new self(
            code: (string) $request->validated('code'),
            name: (string) $request->validated('name'),
            type: (string) $request->validated('type'),
            base_rate: (string) $request->validated('base_rate'),
            currency: strtoupper((string) $request->validated('currency')),
            valid_from: $validFrom !== null ? new \DateTimeImmutable((string) $validFrom) : null,
            valid_to: $validTo !== null ? new \DateTimeImmutable((string) $validTo) : null,
            min_stay: $request->validated('min_stay') !== null
                ? (int) $request->validated('min_stay')
                : null,
            max_stay: $request->validated('max_stay') !== null
                ? (int) $request->validated('max_stay')
                : null,
            closed_to_arrival: (bool) $request->validated('closed_to_arrival', false),
            closed_to_departure: (bool) $request->validated('closed_to_departure', false),
            min_advance_days: $request->validated('min_advance_days') !== null
                ? (int) $request->validated('min_advance_days')
                : null,
            max_advance_days: $request->validated('max_advance_days') !== null
                ? (int) $request->validated('max_advance_days')
                : null,
            room_category_ids: array_values(array_map(
                'strval',
                (array) $request->validated('room_category_ids', [])
            )),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
            description: $request->validated('description'),
            is_public: (bool) $request->validated('is_public', true),
            is_sellable_on_ota: (bool) $request->validated('is_sellable_on_ota', true),
            includes_breakfast: (bool) $request->validated('includes_breakfast', false),
            cancellation_policy_id: $request->validated('cancellation_policy_id'),
            guarantee_policy_id: $request->validated('guarantee_policy_id'),
        );
    }
}
