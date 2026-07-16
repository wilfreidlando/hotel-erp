<?php

declare(strict_types=1);

namespace App\Domain\Rate\Events;

use App\Domain\Rate\Models\YieldRule;
use App\Domain\Support\DomainEvent;

final readonly class YieldRuleCreated implements DomainEvent
{
    public function __construct(public YieldRule $rule) {}
}
