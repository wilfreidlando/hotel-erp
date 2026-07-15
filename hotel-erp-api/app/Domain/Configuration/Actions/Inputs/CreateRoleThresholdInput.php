<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Actions\Inputs;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Numeric;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

final class CreateRoleThresholdInput extends Data
{
    public function __construct(
        #[Required, StringType, Max(64)]
        public readonly string $role_code,

        #[Required, StringType, Max(128)]
        public readonly string $permission,

        #[Max(128)]
        public readonly ?string $resource_type = null,

        #[Required, StringType, Max(32)]
        public readonly string $threshold_type,

        #[Numeric]
        public readonly ?float $threshold_value = null,

        #[Numeric]
        public readonly ?float $threshold_min = null,

        #[Max(3)]
        public readonly ?string $currency = null,

        #[Max(32)]
        public readonly ?string $context = null,

        #[Max(64)]
        public readonly ?string $approval_required_above = null,

        public readonly ?array $conditions = null,

        public readonly ?array $settings = null,

        public readonly string $establishment_id = '',

        public readonly string $actor_id = '',
    ) {}
}
