<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use App\Http\Requests\Api\V1\Establishment\CreateBrandRequest;

/**
 * Transport DTO for "create a new brand under a group".
 */
final readonly class CreateBrandInput
{
    public function __construct(
        public string $group_id,
        public string $name,
        public ?string $code,
        public ?string $description,
        public ?array $charter,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreateBrandRequest $request): self
    {
        $data = $request->validated();

        return new self(
            group_id: $data['group_id'],
            name: $data['name'],
            code: $data['code'] ?? null,
            description: $data['description'] ?? null,
            charter: $data['charter'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
