<?php

declare(strict_types=1);

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Services\LamportCounter;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('returns a strictly increasing per-establishment Lamport seq', function (): void {
    $group = Group::factory()->create();
    $est = Establishment::factory()->create(['group_id' => $group->id]);

    $lamport = app(LamportCounter::class);
    $a = $lamport->next($est->id);
    $b = $lamport->next($est->id);
    $c = $lamport->next($est->id);

    expect($a)->toBe(1);
    expect($b)->toBe(2);
    expect($c)->toBe(3);
});

it('honours a client-supplied observed seq (offline reconciliation)', function (): void {
    $group = Group::factory()->create();
    $est = Establishment::factory()->create(['group_id' => $group->id]);

    $lamport = app(LamportCounter::class);
    $lamport->next($est->id); // server = 1
    $lamport->next($est->id); // server = 2
    $next = $lamport->observe($est->id, 100); // client said 100

    // Server should bump past the observed value.
    expect($next)->toBe(101);
});

it('persists lamport_seq on stock_movements', function (): void {
    $group = Group::factory()->create();
    $est = Establishment::factory()->create(['group_id' => $group->id]);
    $wh = StockWarehouseFactory::new()->kitchen()->create(['establishment_id' => $est->id]);
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $est->id,
        'default_warehouse_id' => $wh->id,
    ]);

    $m1 = app(RecordStockMovementAction::class)
        ->execute(new RecordStockMovementInput(
            establishment_id: $est->id,
            stock_item_id: $item->id,
            warehouse_id: $wh->id,
            type: StockMovementType::PURCHASE_RECEIPT,
            quantity: '5',
            unit_cost: '1.0000',
            stock_operation_id: 'lamport-test-1',
        ));
    $m2 = app(RecordStockMovementAction::class)
        ->execute(new RecordStockMovementInput(
            establishment_id: $est->id,
            stock_item_id: $item->id,
            warehouse_id: $wh->id,
            type: StockMovementType::PURCHASE_RECEIPT,
            quantity: '3',
            unit_cost: '1.0000',
            stock_operation_id: 'lamport-test-2',
        ));

    expect((int) $m1->lamport_seq)->toBe(1);
    expect((int) $m2->lamport_seq)->toBe(2);
    expect((int) $m2->lamport_seq)->toBeGreaterThan((int) $m1->lamport_seq);
});
