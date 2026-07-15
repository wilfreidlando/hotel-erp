<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class UpdateWorkflowInput extends Data
{
    public function __construct(
        public readonly ?string $name = null,

        #[Max(128)]
        public readonly ?string $name_ = null,

        public readonly ?string $description = null,

        public readonly ?string $status = null,

        public readonly ?array $conditions = null,

        public readonly ?array $settings = null,

        public readonly string $actor_id = '',
    ) {}
}
