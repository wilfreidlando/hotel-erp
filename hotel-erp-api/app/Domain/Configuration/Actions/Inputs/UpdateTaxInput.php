<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class UpdateTaxInput extends Data
{
    public function __construct(
        public readonly ?string $name = null,

        #[Max(128)]
        public readonly ?string $name_ = null,

        #[Max(32)]
        public readonly ?string $type = null,

        #[Numeric, Max(9999.9999)]
        public readonly ?float $rate = null,

        public readonly ?float $min_amount = null,

        public readonly ?float $max_amount = null,

        #[Max(32)]
        public readonly ?string $applies_to = null,

        public readonly ?bool $is_inclusive = null,

        public readonly ?string $effective_from = null,

        public readonly ?string $effective_until = null,

        public readonly ?string $status = null,

        public readonly ?array $settings = null,

        public readonly string $actor_id = '',
    ) {}
}
