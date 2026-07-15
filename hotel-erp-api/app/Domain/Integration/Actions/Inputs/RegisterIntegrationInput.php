<?php

declare(strict_types=1);

namespace App\Domain\Integration\Actions\Inputs;

use App\Domain\Integration\Models\Integration;
use App\Http\Requests\Api\V1\Integration\RegisterIntegrationRequest;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/**
 * Input DTO for registering a new integration.
 */
final class RegisterIntegrationInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(64)]
        public readonly string $name,

        #[Required]
        public readonly string $type,

        public readonly ?string $description,

        public readonly ?string $endpoint_url,

        /** @var array<string, mixed>|null */
        public readonly ?array $credentials,

        /** @var array<string, mixed>|null */
        public readonly ?array $options,

        /** @var array<string, mixed>|null */
        public readonly ?array $metadata,

        // Context — resolved by the factory
        public readonly string $establishment_id,
    ) {}

    /**
     * Build from a validated HTTP request plus the current establishment context.
     */
    public static function fromRequest(RegisterIntegrationRequest $request): self
    {
        $data = $request->validated();

        return new self(
            name: $data['name'],
            type: $data['type'],
            description: $data['description'] ?? null,
            endpoint_url: $data['endpoint_url'] ?? null,
            credentials: $data['credentials'] ?? null,
            options: $data['options'] ?? null,
            metadata: $data['metadata'] ?? null,
            establishment_id: Integration::currentTenantId() ?? '',
        );
    }
}
