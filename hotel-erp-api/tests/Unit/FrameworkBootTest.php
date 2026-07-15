<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Shared\Support\UuidV7;
use Illuminate\Support\Str;

/**
 * Trivial sanity check proving the framework, autoloader and our
 * Phase-0 helpers are wired correctly. This test MUST stay green
 * before any domain code lands — it's the CI smoke test.
 */
it('boots the framework and generates UUID v7 keys', function (): void {
    expect(UuidV7::fresh())
        ->toBeString()
        ->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/');
    expect(Str::uuid7())->not->toBe(UuidV7::fresh());
});

it('ships Laravel 12 as the framework', function (): void {
    expect(app()->version())->toStartWith('12.');
});
