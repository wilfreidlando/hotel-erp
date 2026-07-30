<?php

declare(strict_types=1);

use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Enums\StockTransferStatus;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\StockWarehouse;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('creates a transfer and writes two symmetric movements', function (): void {
    $kitchen = StockWarehouseFactory::new()->kitchen()->create();
    $bar = StockWarehouseFactory::new()->bar()->create([
        'establishment_id' => $kitchen->establishment_id,
    ]);
    $item = StockItemFactory::new()->beverage()->create([
        'establishment_id' => $kitchen->establishment_id,
        'default_warehouse_id' => $bar->id,
    ]);

    $action = app(\App\Domain\Inventory\Actions\RecordStockMovementAction::class);
    $action->execute(new \App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput(
        establishment_id: $kitchen->establishment_id,
        stock_item_id: $item->id,
        warehouse_id: $kitchen->id,
        type: StockMovementType::PURCHASE_RECEIPT,
        quantity: '20',
        unit_cost: '5.0000',
        actor_user_id: null,
    ));

    $transfer = app(\App\Domain\Inventory\Actions\CreateStockTransferAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\CreateStockTransferInput(
            establishment_id: $kitchen->establishment_id,
            source_warehouse_id: $kitchen->id,
            target_warehouse_id: $bar->id,
            lines: [['stock_item_id' => $item->id, 'quantity' => '5']],
        ), 'user-1');

    expect($transfer->status)->toBe(StockTransferStatus::COMPLETED);
    expect($transfer->lines)->toHaveCount(1);

    $srcLevel = StockLevel::query()
        ->where('stock_item_id', $item->id)
        ->where('warehouse_id', $kitchen->id)
        ->first();
    $tgtLevel = StockLevel::query()
        ->where('stock_item_id', $item->id)
        ->where('warehouse_id', $bar->id)
        ->first();

    expect((float) $srcLevel->quantity_on_hand)->toBe(15.0);
    expect((float) $tgtLevel->quantity_on_hand)->toBe(5.0);
});

it('rejects a transfer between source and target the same warehouse', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();

    expect(fn () => app(\App\Domain\Inventory\Actions\CreateStockTransferAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\CreateStockTransferInput(
            establishment_id: $warehouse->establishment_id,
            source_warehouse_id: $warehouse->id,
            target_warehouse_id: $warehouse->id,
            lines: [['stock_item_id' => \App\Support\Ids\UuidV7::generate(), 'quantity' => '1']],
        ), 'user-1'))->toThrow(\RuntimeException::class);
});
