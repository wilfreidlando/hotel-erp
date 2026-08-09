<?php

declare(strict_types=1);

use App\Domain\Inventory\Enums\InventoryCountStatus;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockMovement;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;

// NB : TestCase est appliqué globalement par `tests/Pest.php:7`
// (`uses(TestCase::class)->in('Feature', 'Unit')`). Pas de `uses()`
// ici — la déclaration au niveau fichier est en conflit avec Pest
// depuis Pest 2.x. Régression corrigée le 9 août 2026 (chantier 7,
// couverture minimale des portails).

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('runs an inventory count, applies INVENTORY_ADJUSTMENT movements on validation', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
        'cost_price' => 5.0,
    ]);

    // Initial stock: 10 units
    app(\App\Domain\Inventory\Actions\RecordStockMovementAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput(
            establishment_id: $warehouse->establishment_id,
            stock_item_id: $item->id,
            warehouse_id: $warehouse->id,
            type: StockMovementType::PURCHASE_RECEIPT,
            quantity: '10',
            unit_cost: '5.0000',
            actor_user_id: null,
        ));

    // Start count
    $count = app(\App\Domain\Inventory\Actions\CreateInventoryCountAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\CreateInventoryCountInput(
            establishment_id: $warehouse->establishment_id,
            warehouse_id: $warehouse->id,
        ), 'user-1');

    expect($count->status)->toBe(InventoryCountStatus::IN_PROGRESS);

    // Save lines: theoretical=10, counted=8 → variance=-2
    $count = app(\App\Domain\Inventory\Actions\SaveInventoryCountLinesAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\SaveInventoryCountLinesInput(
            count_id: $count->id,
            lines: [['stock_item_id' => $item->id, 'counted_qty' => '8']],
        ));

    expect($count->status)->toBe(InventoryCountStatus::AWAITING_VALIDATION);

    // Validate
    $validated = app(\App\Domain\Inventory\Actions\ValidateInventoryCountAction::class)
        ->execute($count->id, 'manager-1');

    expect($validated->status)->toBe(InventoryCountStatus::VALIDATED);

    $level = StockLevel::query()->where('stock_item_id', $item->id)->first();
    expect((float) $level->quantity_on_hand)->toBe(8.0);

    $adjustment = StockMovement::query()
        ->where('type', StockMovementType::INVENTORY_ADJUSTMENT->value)
        ->first();
    expect($adjustment)->not->toBeNull();
    expect((float) $adjustment->quantity)->toBe(-2.0);
});

it('refuses to edit a validated count', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
    ]);

    $count = app(\App\Domain\Inventory\Actions\CreateInventoryCountAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\CreateInventoryCountInput(
            establishment_id: $warehouse->establishment_id,
            warehouse_id: $warehouse->id,
        ), 'user-1');

    app(\App\Domain\Inventory\Actions\SaveInventoryCountLinesAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\SaveInventoryCountLinesInput(
            count_id: $count->id,
            lines: [['stock_item_id' => $item->id, 'counted_qty' => '0']],
        ));

    app(\App\Domain\Inventory\Actions\ValidateInventoryCountAction::class)
        ->execute($count->id, 'manager-1');

    expect(fn () => app(\App\Domain\Inventory\Actions\SaveInventoryCountLinesAction::class)
        ->execute(new \App\Domain\Inventory\Actions\Inputs\SaveInventoryCountLinesInput(
            count_id: $count->id,
            lines: [['stock_item_id' => $item->id, 'counted_qty' => '5']],
        )))->toThrow(\RuntimeException::class);
});
