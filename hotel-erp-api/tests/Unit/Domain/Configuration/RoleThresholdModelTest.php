<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Configuration;

use App\Domain\Configuration\Models\RoleThreshold;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

describe('RoleThreshold model', function (): void {
    it('requires approval when amount exceeds threshold', function (): void {
        $threshold = new RoleThreshold([
            'threshold_type' => RoleThreshold::THRESHOLD_AMOUNT,
            'threshold_value' => 5000.00,
        ]);

        expect($threshold->requiresApproval(6000.00))->toBeTrue()
            ->and($threshold->requiresApproval(3000.00))->toBeFalse();
    });

    it('is within threshold when value is between min and max', function (): void {
        $threshold = new RoleThreshold([
            'threshold_min' => 100.00,
            'threshold_value' => 10000.00,
        ]);

        expect($threshold->isWithinThreshold(5000.00))->toBeTrue()
            ->and($threshold->isWithinThreshold(50.00))->toBeFalse() // below min
            ->and($threshold->isWithinThreshold(15000.00))->toBeFalse(); // above max
    });

    it('does not require approval when no threshold set', function (): void {
        $threshold = new RoleThreshold([
            'threshold_value' => null,
        ]);

        expect($threshold->requiresApproval(1000000.00))->toBeFalse();
    });
});
