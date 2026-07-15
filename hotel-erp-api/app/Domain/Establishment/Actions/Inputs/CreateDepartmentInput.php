<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use App\Http\Requests\Api\V1\Establishment\CreateDepartmentRequest;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * Transport DTO for "create a new department in an establishment".
 *
 * The `establishment_id` is resolved from the request (if explicitly
 * provided) or from the current tenancy context (the middleware sets
 * it before this DTO is built).
 */
final readonly class CreateDepartmentInput
{
    public function __construct(
        public string $establishment_id,
        public string $code,
        public string $name,
        public ?string $color,
        public bool $is_operational,
        public ?array $settings,
        public string $actor_id,
    ) {}

    public static function fromRequest(CreateDepartmentRequest $request, TenancyContext $context): self
    {
        $data = $request->validated();

        $establishmentId = $data['establishment_id']
            ?? $context->currentEstablishmentId()
            ?? $request->header('X-Establishment-Id');

        if (! $establishmentId) {
            throw new \RuntimeException('establishment_id is required (body, header, or tenancy context).');
        }

        return new self(
            establishment_id: $establishmentId,
            code: $data['code'],
            name: $data['name'],
            color: $data['color'] ?? null,
            is_operational: (bool) ($data['is_operational'] ?? true),
            settings: $data['settings'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
