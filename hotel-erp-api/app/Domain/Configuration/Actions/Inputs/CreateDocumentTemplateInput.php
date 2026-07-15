<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class CreateDocumentTemplateInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(128)]
        public readonly string $name,

        #[Required, StringType, Max(64)]
        public readonly string $type,

        public readonly string $language = 'en',

        #[Required]
        public readonly string $content = '',

        public readonly string $format = 'html',

        public readonly bool $is_default = false,

        public readonly ?array $variables = null,

        public readonly ?array $settings = null,

        public readonly string $establishment_id = '',

        public readonly string $actor_id = '',
    ) {}
}
