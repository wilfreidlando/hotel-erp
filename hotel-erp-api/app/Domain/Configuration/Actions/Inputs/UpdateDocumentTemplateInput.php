<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class UpdateDocumentTemplateInput extends Data
{
    public function __construct(
        public readonly ?string $name = null,

        #[Max(128)]
        public readonly ?string $name_ = null,

        public readonly ?string $content = null,

        #[Max(16)]
        public readonly ?string $format = null,

        #[Max(10)]
        public readonly ?string $language = null,

        public readonly ?bool $is_default = null,

        public readonly ?string $status = null,

        public readonly ?array $variables = null,

        public readonly ?array $settings = null,

        public readonly string $actor_id = '',
    ) {}
}
