<?php

declare(strict_types=1);

use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Pos\Exceptions\UnauthorizedManagerAdjustmentException;
use App\Domain\Settlement\Services\AdjustmentThresholdGuard;
use Database\Factories\Domain\Establishment\Models\EstablishmentFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('allows a small DISCOUNT when no threshold is configured', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);
    $guard = new AdjustmentThresholdGuard;

    // No row in role_thresholds — guard lets everything through.
    $guard->assertAuthorised(
        establishmentId: $establishment->id,
        kind: 'DISCOUNT',
        amount: 50.0,
        saleTotal: 1000.0,
        actorUserId: 'test-actor',
        actorHasRole: fn (string $role): bool => false,
    );

    expect(true)->toBeTrue(); // no exception thrown
});

it('rejects a DISCOUNT above the percentage threshold when the actor has no approval role', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);

    // Seed a 10 % threshold with approval role `pos_lead`.
    RoleThreshold::create([
        'establishment_id' => $establishment->id,
        'role_code' => 'SERVER',
        'permission' => 'establishment.pos.apply_adjustment',
        'threshold_type' => 'percentage',
        'threshold_value' => 10.00,
        'approval_required_above' => 'pos_lead',
        'status' => 'active',
    ]);

    $guard = new AdjustmentThresholdGuard;

    expect(fn () => $guard->assertAuthorised(
        establishmentId: $establishment->id,
        kind: 'DISCOUNT',
        amount: 200.0,    // 200 / 1000 = 20 % — above the 10 % threshold
        saleTotal: 1000.0,
        actorUserId: 'test-actor',
        actorHasRole: fn (string $role): bool => false, // server does NOT carry pos_lead
    ))->toThrow(UnauthorizedManagerAdjustmentException::class);
});

it('accepts a DISCOUNT above the percentage threshold when the actor has the approval role', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);

    RoleThreshold::create([
        'establishment_id' => $establishment->id,
        'role_code' => 'SERVER',
        'permission' => 'establishment.pos.apply_adjustment',
        'threshold_type' => 'percentage',
        'threshold_value' => 10.00,
        'approval_required_above' => 'pos_lead',
        'status' => 'active',
    ]);

    $guard = new AdjustmentThresholdGuard;

    $guard->assertAuthorised(
        establishmentId: $establishment->id,
        kind: 'DISCOUNT',
        amount: 200.0,
        saleTotal: 1000.0,
        actorUserId: 'pos-lead-actor',
        actorHasRole: fn (string $role): bool => $role === 'pos_lead',
    );

    expect(true)->toBeTrue();
});

it('rejects a COMP above the amount threshold when the actor has no approval role', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);

    RoleThreshold::create([
        'establishment_id' => $establishment->id,
        'role_code' => 'SERVER',
        'permission' => 'establishment.pos.apply_adjustment',
        'threshold_type' => 'amount',
        'threshold_value' => 25000.00,
        'approval_required_above' => 'pos_lead',
        'status' => 'active',
    ]);

    $guard = new AdjustmentThresholdGuard;

    expect(fn () => $guard->assertAuthorised(
        establishmentId: $establishment->id,
        kind: 'COMP',
        amount: 30000.0, // above 25 000 XAF
        saleTotal: 50000.0,
        actorUserId: 'test-actor',
        actorHasRole: fn (string $role): bool => false,
    ))->toThrow(UnauthorizedManagerAdjustmentException::class);
});

it('accepts GRATUITY without any threshold check', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);

    $guard = new AdjustmentThresholdGuard;

    // No RoleThreshold rows — guard must let through GRATUITY unconditionally.
    $guard->assertAuthorised(
        establishmentId: $establishment->id,
        kind: 'GRATUITY',
        amount: 999_999.0,
        saleTotal: 1_000_000.0,
        actorUserId: 'test-actor',
        actorHasRole: fn (string $role): bool => false,
    );

    expect(true)->toBeTrue();
});

it('accepts TIP without any threshold check', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);

    $guard = new AdjustmentThresholdGuard;

    $guard->assertAuthorised(
        establishmentId: $establishment->id,
        kind: 'TIP',
        amount: 1_000_000.0,
        saleTotal: 1_000_000.0,
        actorUserId: 'test-actor',
        actorHasRole: fn (string $role): bool => false,
    );

    expect(true)->toBeTrue();
});
