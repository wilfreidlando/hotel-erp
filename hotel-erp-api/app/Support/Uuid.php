<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Local UUID helpers (kept alongside UuidV7 for convenience).
 */
final class Uuid
{
    public static function v4(): string
    {
        return (string) Str::uuid();
    }
}
