<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use App\Http\Requests\Api\V1\Establishment\CreateGroupRequest;

/**
 * Transport DTO for "create a new group".
 */
final readonly class CreateGroupInput
{
    public function __construct(
        public string $name,
        public ?string $legal_name,
        public ?string $tax_id,
        public ?string $country_code,
        public ?array $settings,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreateGroupRequest $request): self
    {
        $data = $request->validated();

        return new self(
            name: $data['name'],
            legal_name: $data['legal_name'] ?? null,
            tax_id: $data['tax_id'] ?? null,
            country_code: $data['country_code'] ?? null,
            settings: $data['settings'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
