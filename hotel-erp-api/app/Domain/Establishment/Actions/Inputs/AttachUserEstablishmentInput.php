<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use App\Http\Requests\Api\V1\Establishment\AttachUserEstablishmentRequest;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * Transport DTO for "attach a user to an establishment".
 *
 * Idempotent: if the pivot row already exists, the role/department/
 * active flags are updated. The action also flips `left_at` to null
 * if the membership was previously deactivated.
 */
final readonly class AttachUserEstablishmentInput
{
    public function __construct(
        public string $user_id,
        public string $establishment_id,
        public string $role,
        public ?string $department_id,
        public bool $active,
        public string $actor_id,
    ) {}

    public static function fromRequest(AttachUserEstablishmentRequest $request, TenancyContext $context): self
    {
        $data = $request->validated();

        $establishmentId = $data['establishment_id']
            ?? $context->currentEstablishmentId()
            ?? $request->header('X-Establishment-Id');

        if (! $establishmentId) {
            throw new \RuntimeException('establishment_id is required (body, header, or tenancy context).');
        }

        return new self(
            user_id: $data['user_id'],
            establishment_id: $establishmentId,
            role: $data['role'],
            department_id: $data['department_id'] ?? null,
            active: (bool) ($data['active'] ?? true),
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
