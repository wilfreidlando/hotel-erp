<?php

declare(strict_types=1);

namespace App\Domain\Support\Enums;

/** Who wrote a {@see \App\Domain\Support\Models\SupportMessage}? */
enum SupportAuthorKind: string
{
    case CUSTOMER = 'customer';
    case VENDOR = 'vendor';
    case SYSTEM = 'system';
}
