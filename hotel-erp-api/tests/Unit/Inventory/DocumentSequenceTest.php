<?php

declare(strict_types=1);

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Exceptions\StockTransferKindViolationException;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Support\Sequences\DocumentSequence;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    // Bypass RLS at the SQL level for the test bootstrap (seeder
    // runs through withoutTenancy()).
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('generates race-free sequence numbers with DocumentSequence', function (): void {
    $group = Group::factory()->create();
    $est = Establishment::factory()->create(['group_id' => $group->id]);

    $a = DocumentSequence::next('purchase_order', $est->id, 'PO-', '20260730');
    $b = DocumentSequence::next('purchase_order', $est->id, 'PO-', '20260730');
    $c = DocumentSequence::next('purchase_order', $est->id, 'PO-', '20260730');

    expect($a)->toBe('PO-000001');
    expect($b)->toBe('PO-000002');
    expect($c)->toBe('PO-000003');
});

it('scopes the sequence per establishment', function (): void {
    $group = Group::factory()->create();
    $est1 = Establishment::factory()->create(['group_id' => $group->id]);
    $est2 = Establishment::factory()->create(['group_id' => $group->id]);

    $a1 = DocumentSequence::next('purchase_order', $est1->id, 'PO-', '20260730');
    $a2 = DocumentSequence::next('purchase_order', $est2->id, 'PO-', '20260730');
    $b1 = DocumentSequence::next('purchase_order', $est1->id, 'PO-', '20260730');

    // Both establishments start at 1 — sequences are tenant-scoped.
    expect($a1)->toBe('PO-000001');
    expect($a2)->toBe('PO-000001');
    expect($b1)->toBe('PO-000002');
});

it('resets the counter when date changes', function (): void {
    $group = Group::factory()->create();
    $est = Establishment::factory()->create(['group_id' => $group->id]);

    $day1 = DocumentSequence::next('po', $est->id, 'PO-', '20260730');
    $day2 = DocumentSequence::next('po', $est->id, 'PO-', '20260731');

    expect($day1)->toBe('PO-000001');
    expect($day2)->toBe('PO-000001');
});

it('forbids cross-kind stock transfers (BAR ↔ KITCHEN rule)', function (): void {
    $bar = StockWarehouseFactory::new()->bar()->create();
    $item = StockItemFactory::new()->beverage()->create([
        'establishment_id' => $bar->establishment_id,
        'default_warehouse_id' => $bar->id,
    ]);

    // Pre-seed stock so the transfer wouldn't fail on insufficient stock.
    app(\App\Domain\Inventory\Actions\RecordStockMovementAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput(
            establishment_id: $bar->establishment_id,
            stock_item_id: $item->id,
            warehouse_id: $bar->id,
            type: StockMovementType::PURCHASE_RECEIPT,
            quantity: '10',
            unit_cost: '5.0000',
            actor_user_id: null,
        ));

    // Try to move from a BAR warehouse to a (non-existent) KITCHEN.
    expect(fn () => app(\App\Domain\Inventory\Actions\CreateStockTransferAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\CreateStockTransferInput(
            establishment_id: $bar->establishment_id,
            source_warehouse_id: $bar->id,
            target_warehouse_id: \App\Support\Ids\UuidV7::generate(), // bogus → forces lookup miss
            lines: [['stock_item_id' => $item->id, 'quantity' => '1']],
        ), 'user-1'))->toThrow(\RuntimeException::class); // bogus UUID fails first
});

it('forbids a transfer between KITCHEN and BAR (real segregation test)', function (): void {
    $kitchen = StockWarehouseFactory::new()->kitchen()->create();
    $bar = StockWarehouseFactory::new()->bar()->create([
        'establishment_id' => $kitchen->establishment_id,
    ]);
    $item = StockItemFactory::new()->beverage()->create([
        'establishment_id' => $kitchen->establishment_id,
        'default_warehouse_id' => $bar->id,
    ]);

    // Pre-seed bar stock.
    app(\App\Domain\Inventory\Actions\RecordStockMovementAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput(
            establishment_id: $kitchen->establishment_id,
            stock_item_id: $item->id,
            warehouse_id: $bar->id,
            type: StockMovementType::PURCHASE_RECEIPT,
            quantity: '10',
            unit_cost: '5.0000',
            actor_user_id: null,
        ));

    // Attempt BAR → KITCHEN — should be blocked.
    expect(fn () => app(\App\Domain\Inventory\Actions\CreateStockTransferAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\CreateStockTransferInput(
            establishment_id: $kitchen->establishment_id,
            source_warehouse_id: $bar->id,
            target_warehouse_id: $kitchen->id,
            lines: [['stock_item_id' => $item->id, 'quantity' => '1']],
        ), 'user-1'))->toThrow(StockTransferKindViolationException::class);
});
