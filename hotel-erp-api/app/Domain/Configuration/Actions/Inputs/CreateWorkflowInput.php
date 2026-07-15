<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class CreateWorkflowInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(128)]
        public readonly string $name,

        #[Required, StringType, Max(64)]
        public readonly string $code,

        #[Required, StringType, Max(128)]
        public readonly string $entity_type,

        #[Required, StringType, Max(64)]
        public readonly string $trigger_event,

        public readonly ?string $description = null,

        public readonly ?array $conditions = null,

        public readonly ?array $settings = null,

        public readonly string $establishment_id = '',

        public readonly string $actor_id = '',
    ) {}
}
