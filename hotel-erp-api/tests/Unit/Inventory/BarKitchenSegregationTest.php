<?php

declare(strict_types=1);

use App\Domain\Inventory\Enums\WarehouseKind;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;
use Database\Factories\Domain\Establishment\Models\EstablishmentFactory;

/**
 * ADR-0027 §3 — BAR ↔ KITCHEN segregation is an INVARIANT.
 * This test enforces the rule at the StockConsumptionService level
 * — stations route through the warehouse kind, never cross.
 */
uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('station=BAR routes to a BAR warehouse', function (): void {
    $est = EstablishmentFactory::new()->create();
    $bar = StockWarehouseFactory::new()->bar()->create(['establishment_id' => $est->id]);
    $item = StockItemFactory::new()->beverage()->create([
        'establishment_id' => $est->id,
        'default_warehouse_id' => $bar->id,
    ]);

    $resolved = app(\App\Domain\Inventory\Services\StockConsumptionService::class)
        ->resolveTargetWarehouse($est->id, 'BAR', $item);

    expect($resolved->kind)->toBe(WarehouseKind::BAR);
    expect($resolved->id)->toBe($bar->id);
});

it('station=KITCHEN routes to a KITCHEN warehouse', function (): void {
    $est = EstablishmentFactory::new()->create();
    $kitchen = StockWarehouseFactory::new()->kitchen()->create(['establishment_id' => $est->id]);
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $est->id,
        'default_warehouse_id' => $kitchen->id,
    ]);

    $resolved = app(\App\Domain\Inventory\Services\StockConsumptionService::class)
        ->resolveTargetWarehouse($est->id, 'KITCHEN', $item);

    expect($resolved->kind)->toBe(WarehouseKind::KITCHEN);
});

it('station=BAR never resolves to a KITCHEN warehouse', function (): void {
    $est = EstablishmentFactory::new()->create();
    StockWarehouseFactory::new()->kitchen()->create(['establishment_id' => $est->id]);
    $item = StockItemFactory::new()->beverage()->create(['establishment_id' => $est->id]);

    expect(fn () => app(\App\Domain\Inventory\Services\StockConsumptionService::class)
        ->resolveTargetWarehouse($est->id, 'BAR', $item))
        ->toThrow(\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException::class);
});

it('station=KITCHEN never resolves to a BAR warehouse', function (): void {
    $est = EstablishmentFactory::new()->create();
    StockWarehouseFactory::new()->bar()->create(['establishment_id' => $est->id]);
    $item = StockItemFactory::new()->food()->create(['establishment_id' => $est->id]);

    expect(fn () => app(\App\Domain\Inventory\Services\StockConsumptionService::class)
        ->resolveTargetWarehouse($est->id, 'KITCHEN', $item))
        ->toThrow(\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException::class);
});
