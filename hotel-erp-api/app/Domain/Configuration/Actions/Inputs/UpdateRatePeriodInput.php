<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class UpdateRatePeriodInput extends Data
{
    public function __construct(
        public readonly ?string $name = null,

        #[Max(128)]
        public readonly ?string $name_ = null,

        #[Max(32)]
        public readonly ?string $season = null,

        public readonly ?string $start_date = null,

        public readonly ?string $end_date = null,

        public readonly ?int $priority = null,

        #[Numeric]
        public readonly ?float $adjustment_percent = null,

        public readonly ?bool $is_override = null,

        public readonly ?array $day_of_week_override = null,

        public readonly ?string $status = null,

        public readonly ?array $settings = null,

        public readonly string $actor_id = '',
    ) {}
}
