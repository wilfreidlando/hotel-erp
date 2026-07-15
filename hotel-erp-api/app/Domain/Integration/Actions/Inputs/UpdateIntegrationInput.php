<?php

declare(strict_types=1);

namespace App\Domain\Integration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

/**
 * Input DTO for updating integration configuration (credentials, options).
 */
final class UpdateIntegrationInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(64)]
        public readonly string $name,

        public readonly ?string $description,

        public readonly ?string $endpoint_url,

        /** @var array<string, mixed>|null */
        public readonly ?array $credentials,

        /** @var array<string, mixed>|null */
        public readonly ?array $options,

        /** @var array<string, mixed>|null */
        public readonly ?array $metadata,
    ) {}
}
