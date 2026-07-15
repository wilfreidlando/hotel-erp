<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Date;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class CreateRatePeriodInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(128)]
        public readonly string $name,

        #[Required, StringType, Max(32)]
        public readonly string $code,

        #[Required, StringType, Max(32)]
        public readonly string $season,

        #[Required, Date]
        public readonly string $start_date,

        #[Required, Date]
        public readonly string $end_date,

        public readonly int $priority = 50,

        #[Numeric]
        public readonly float $adjustment_percent = 0.00,

        public readonly bool $is_override = false,

        public readonly ?array $day_of_week_override = null,

        public readonly ?array $settings = null,

        public readonly string $establishment_id = '',

        public readonly string $actor_id = '',
    ) {}
}
