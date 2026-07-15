<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Configuration;

use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Configuration\Models\Tax;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

describe('Tax model', function (): void {
    it('detects if effective on a given date', function (): void {
        $tax = new Tax([
            'effective_from' => now()->subDay(),
            'effective_until' => now()->addMonth(),
        ]);

        expect($tax->isEffectiveOn(now()))->toBeTrue()
            ->and($tax->isEffectiveOn(now()->subYear()))->toBeFalse()
            ->and($tax->isEffectiveOn(now()->addYear()))->toBeFalse();
    });

    it('detects active status', function (): void {
        $active = new Tax(['status' => Tax::STATUS_ACTIVE]);
        $inactive = new Tax(['status' => Tax::STATUS_INACTIVE]);

        expect($active->isActive())->toBeTrue()
            ->and($inactive->isActive())->toBeFalse();
    });
});

describe('RatePeriod model', function (): void {
    it('detects if active on a given date', function (): void {
        $period = new RatePeriod([
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
        ]);

        expect($period->isActiveOn(now()))->toBeTrue()
            ->and($period->isActiveOn(now()->subYear()))->toBeFalse()
            ->and($period->isActiveOn(now()->addYear()))->toBeFalse();
    });

    it('respects day-of-week override', function (): void {
        $period = new RatePeriod([
            'day_of_week_override' => [1, 2, 3, 4, 5], // Mon-Fri
        ]);

        expect($period->appliesToDayOfWeek(1))->toBeTrue() // Monday
            ->and($period->appliesToDayOfWeek(6))->toBeFalse() // Saturday
            ->and($period->appliesToDayOfWeek(0))->toBeFalse(); // Sunday
    });

    it('allows all days when no override set', function (): void {
        $period = new RatePeriod(['day_of_week_override' => null]);

        expect($period->appliesToDayOfWeek(0))->toBeTrue()
            ->and($period->appliesToDayOfWeek(6))->toBeTrue();
    });
});
