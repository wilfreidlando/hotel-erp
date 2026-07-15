<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class UpdateCurrencyInput extends Data
{
    public function __construct(
        public readonly ?string $name = null,

        #[Max(64)]
        public readonly ?string $name_ = null,

        #[Max(8)]
        public readonly ?string $symbol = null,

        public readonly ?int $decimal_places = null,

        public readonly ?string $decimal_separator = null,

        public readonly ?string $thousands_separator = null,

        #[Max(8)]
        public readonly ?string $symbol_position = null,

        #[Numeric]
        public readonly ?float $exchange_rate_to_base = null,

        #[Max(3)]
        public readonly ?string $base_currency = null,

        public readonly ?bool $is_base = null,

        public readonly ?string $status = null,

        public readonly ?array $settings = null,

        public readonly string $actor_id = '',
    ) {}
}
