<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class CreateTaxInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(128)]
        public readonly string $name,

        #[Required, StringType, Max(32)]
        public readonly string $code,

        #[Required, StringType, Max(32)]
        public readonly string $type,

        #[Required, Numeric, Max(9999.9999)]
        public readonly float $rate,

        public readonly ?float $min_amount,

        public readonly ?float $max_amount,

        #[Required, StringType, Max(32)]
        public readonly string $applies_to,

        public readonly bool $is_inclusive,

        public readonly ?string $effective_from,

        public readonly ?string $effective_until,

        public readonly ?array $settings,

        // context resolved by the factory
        public readonly string $establishment_id,

        public readonly string $actor_id,
    ) {}
}
