<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use App\Domain\Establishment\Models\Group;
use App\Http\Requests\Api\V1\CreateEstablishmentRequest;
use App\Support\Tenancy\Contracts\TenancyContext;
use RuntimeException;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/**
 * Transport DTO for "create a new establishment".
 *
 * Built by `CreateEstablishmentInput::fromRequest()`, which:
 *   - Resolves the target `group_id` (X-Group-Id header or user's first
 *     active establishment) — context that the HTTP layer knows about
 *     but the action does not.
 *   - Throws `GroupContextRequiredException` if no group can be resolved.
 *   - Snapshots the actor id (for audit and event emission).
 *
 * The action `CreateEstablishmentAction::execute(CreateEstablishmentInput $input)`
 * receives this DTO and never sees the HTTP request. That's the contract.
 */
final class CreateEstablishmentInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(128)]
        public readonly string $name,

        public readonly ?string $legal_name,

        public readonly ?string $tax_id,

        #[Required, StringType, Max(2)]
        public readonly string $country_code,

        #[Required, StringType, Max(64)]
        public readonly string $timezone,

        #[Required, StringType, Max(3)]
        public readonly string $currency,

        public readonly ?int $star_rating,

        public readonly ?string $category,

        public readonly ?string $brand_id,

        public readonly ?array $address,

        public readonly ?array $coordinates,

        public readonly string $check_in_time,

        public readonly string $check_out_time,

        public readonly ?array $settings,

        // ---- context resolved by the factory, not by the request ----
        public readonly string $group_id,

        public readonly string $actor_id,
    ) {}

    /**
     * Resolve the DTO from the validated HTTP request.
     *
     * @throws GroupContextRequiredException
     */
    public static function fromRequest(CreateEstablishmentRequest $request): self
    {
        $user = $request->user();
        $groupId = $request->header('X-Group-Id')
            ?? $user?->establishments()->wherePivot('active', true)->value('group_id');

        if (! $groupId) {
            throw new GroupContextRequiredException();
        }

        // Verify the group exists before handing it to the action — the
        // action can then trust its inputs.
        if (! Group::query()->withoutTenancy()->whereKey($groupId)->exists()) {
            throw new GroupNotFoundException($groupId);
        }

        $data = $request->validated();

        return new self(
            name: $data['name'],
            legal_name: $data['legal_name'] ?? null,
            tax_id: $data['tax_id'] ?? null,
            country_code: $data['country_code'],
            timezone: $data['timezone'],
            currency: $data['currency'],
            star_rating: $data['star_rating'] ?? null,
            category: $data['category'] ?? null,
            brand_id: $data['brand_id'] ?? null,
            address: $data['address'] ?? null,
            coordinates: $data['coordinates'] ?? null,
            check_in_time: $data['check_in_time'] ?? '15:00',
            check_out_time: $data['check_out_time'] ?? '11:00',
            settings: $data['settings'] ?? null,
            group_id: $groupId,
            actor_id: (string) $user->getKey(),
        );
    }
}
