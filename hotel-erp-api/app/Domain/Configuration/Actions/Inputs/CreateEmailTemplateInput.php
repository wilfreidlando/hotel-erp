<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class CreateEmailTemplateInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(128)]
        public readonly string $name,

        #[Required, StringType, Max(64)]
        public readonly string $trigger,

        #[Required, StringType, Max(255)]
        public readonly string $subject,

        #[Required]
        public readonly string $body_text = '',

        #[Required]
        public readonly string $body_html = '',

        public readonly string $language = 'en',

        #[Max(128)]
        public readonly ?string $from_name = null,

        #[Max(255)]
        public readonly ?string $from_address = null,

        #[Max(255)]
        public readonly ?string $reply_to = null,

        public readonly ?array $variables = null,

        public readonly ?array $conditions = null,

        public readonly bool $is_default = false,

        public readonly ?array $settings = null,

        public readonly string $establishment_id = '',

        public readonly string $actor_id = '',
    ) {}
}
