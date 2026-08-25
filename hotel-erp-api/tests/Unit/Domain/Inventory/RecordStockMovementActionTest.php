<?php

declare(strict_types=1);

use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Enums\WarehouseKind;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Inventory\Services\StockValuationService;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;


beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    // The new inventory tables have RLS; we bypass it for the
    // test bootstrap so the BelongsToTenant global scope doesn't
    // hide everything (no establishment is set in test context).
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('records an inbound movement and updates the level', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
        'cost_price' => 5.0,
    ]);

    $action = app(RecordStockMovementAction::class);
    $movement = $action->execute(new RecordStockMovementInput(
        establishment_id: $warehouse->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $warehouse->id,
        type: StockMovementType::PURCHASE_RECEIPT,
        quantity: '10',
        unit_cost: '5.0000',
        source_type: 'manual',
        actor_user_id: null,
    ));

    expect($movement->id)->not->toBeNull();
    expect((float) $movement->quantity)->toBe(10.0);

    $level = StockLevel::query()->where('stock_item_id', $item->id)->first();
    expect((float) $level->quantity_on_hand)->toBe(10.0);
    expect((float) $level->average_cost)->toBe(5.0);
});

it('computes weighted average cost on subsequent receipts', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
    ]);

    $action = app(RecordStockMovementAction::class);

    // First receipt: 10 @ 4.00
    $action->execute(new RecordStockMovementInput(
        establishment_id: $warehouse->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $warehouse->id,
        type: StockMovementType::PURCHASE_RECEIPT,
        quantity: '10',
        unit_cost: '4.0000',
        actor_user_id: null,
    ));

    // Second receipt: 10 @ 6.00 → expected avg = (10*4 + 10*6) / 20 = 5.00
    $action->execute(new RecordStockMovementInput(
        establishment_id: $warehouse->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $warehouse->id,
        type: StockMovementType::PURCHASE_RECEIPT,
        quantity: '10',
        unit_cost: '6.0000',
        actor_user_id: null,
    ));

    $level = StockLevel::query()->where('stock_item_id', $item->id)->first();
    expect((float) $level->quantity_on_hand)->toBe(20.0);
    expect((float) $level->average_cost)->toBe(5.0);
});

it('throws insufficient stock when outbound exceeds on hand', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
    ]);

    $action = app(RecordStockMovementAction::class);

    // SALE_CONSUMPTION now opts in to `allow_negative` by default
    // (ADR-0029 §5). Use a strict-by-default type to verify the
    // error path is still raised when the establishment has not
    // opted in to the relaxed rule.
    expect(fn () => $action->execute(new RecordStockMovementInput(
        establishment_id: $warehouse->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $warehouse->id,
        type: StockMovementType::WASTAGE,
        quantity: '-5',
        actor_user_id: null,
    )))->toThrow(InsufficientStockException::class);
});

it('honors allow_negative per type when establishment has opted in', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
    ]);

    // Audit M34 Lot G — opt in to allow_negative for MAINTENANCE_CONSUMPTION.
    \App\Domain\Inventory\Models\EstablishmentInventorySettings::query()->updateOrCreate(
        ['establishment_id' => $warehouse->establishment_id],
        ['allow_negative_maintenance_consumption' => true],
    );

    $action = app(RecordStockMovementAction::class);
    $movement = $action->execute(new RecordStockMovementInput(
        establishment_id: $warehouse->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $warehouse->id,
        type: StockMovementType::MAINTENANCE_CONSUMPTION,
        quantity: '-3',
        actor_user_id: null,
    ));
    expect($movement)->not->toBeNull();
    expect((float) $movement->quantity)->toBe(-3.0);

    $level = \App\Domain\Inventory\Models\StockLevel::query()
        ->where('stock_item_id', $item->id)
        ->firstOrFail();
    expect((float) $level->quantity_on_hand)->toBe(-3.0);
});

it('is idempotent on stock_operation_id', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
    ]);

    $action = app(RecordStockMovementAction::class);
    $opId = \App\Support\Ids\UuidV7::generate();

    $first = $action->execute(new RecordStockMovementInput(
        establishment_id: $warehouse->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $warehouse->id,
        type: StockMovementType::PURCHASE_RECEIPT,
        quantity: '10',
        unit_cost: '5.0000',
        stock_operation_id: $opId,
        actor_user_id: null,
    ));
    $second = $action->execute(new RecordStockMovementInput(
        establishment_id: $warehouse->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $warehouse->id,
        type: StockMovementType::PURCHASE_RECEIPT,
        quantity: '10',
        unit_cost: '5.0000',
        stock_operation_id: $opId,
        actor_user_id: null,
    ));

    expect($first->id)->toBe($second->id);

    $level = StockLevel::query()->where('stock_item_id', $item->id)->first();
    expect((float) $level->quantity_on_hand)->toBe(10.0); // not 20
});

it('computes total establishment valuation by kind', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
        'cost_price' => 5.0,
    ]);

    $action = app(RecordStockMovementAction::class);
    $action->execute(new RecordStockMovementInput(
        establishment_id: $warehouse->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $warehouse->id,
        type: StockMovementType::PURCHASE_RECEIPT,
        quantity: '20',
        unit_cost: '5.0000',
        actor_user_id: null,
    ));

    $service = app(StockValuationService::class);
    $valuation = $service->valueEstablishment($warehouse->establishment_id);

    expect((float) $valuation['total_quantity'])->toBe(20.0);
    expect((float) $valuation['total_value'])->toBe(100.0);
    expect($valuation['by_kind'])->toHaveKey('FOOD');
});

it('bar ↔ kitchen segregation: warehouse kind is enforced', function (): void {
    $barWarehouse = StockWarehouseFactory::new()->bar()->create();
    $foodItem = StockItemFactory::new()->food()->create([
        'establishment_id' => $barWarehouse->establishment_id,
        'default_warehouse_id' => $barWarehouse->id,
        'kind' => 'FOOD',
    ]);

    $resolver = app(\App\Domain\Inventory\Services\StockConsumptionService::class);

    expect(fn () => $resolver->resolveTargetWarehouse(
        establishmentId: $barWarehouse->establishment_id,
        station: 'KITCHEN', // Food item asks for KITCHEN warehouse
        stockItem: $foodItem,
    ))->toThrow(\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException::class);
});
