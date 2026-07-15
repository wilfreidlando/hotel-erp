<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use App\Http\Requests\Api\V1\Establishment\RegisterTerminalRequest;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * Transport DTO for "register a new terminal in an establishment".
 */
final readonly class RegisterTerminalInput
{
    public function __construct(
        public string $establishment_id,
        public ?string $department_id,
        public string $name,
        public string $type,
        public string $device_id,
        public ?string $platform,
        public ?string $app_version,
        public ?array $capabilities,
        public string $actor_id,
    ) {}

    public static function fromRequest(RegisterTerminalRequest $request, TenancyContext $context): self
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
            department_id: $data['department_id'] ?? null,
            name: $data['name'],
            type: $data['type'],
            device_id: $data['device_id'],
            platform: $data['platform'] ?? null,
            app_version: $data['app_version'] ?? null,
            capabilities: $data['capabilities'] ?? null,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
