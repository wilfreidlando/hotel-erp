<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class CreateCurrencyInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(3)]
        public readonly string $code,

        #[Required, StringType, Max(64)]
        public readonly string $name,

        #[Required, StringType, Max(8)]
        public readonly string $symbol,

        public readonly int $decimal_places = 2,

        public readonly string $decimal_separator = ',',

        public readonly string $thousands_separator = ' ',

        public readonly string $symbol_position = 'before',

        #[Numeric]
        public readonly ?float $exchange_rate_to_base = null,

        #[Max(3)]
        public readonly ?string $base_currency = null,

        public readonly bool $is_base = false,

        public readonly ?array $settings = null,

        public readonly string $establishment_id = '',

        public readonly string $actor_id = '',
    ) {}
}
