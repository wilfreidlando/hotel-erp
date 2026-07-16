<?php

declare(strict_types=1);

namespace App\Domain\Rate\Events;

use App\Domain\Rate\Models\PromoCode;
use App\Domain\Support\DomainEvent;

final readonly class PromoCodeCreated implements DomainEvent
{
    public function __construct(public PromoCode $code) {}
}
