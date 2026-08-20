<?php

declare(strict_types=1);

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Support\Lamport\LamportClock;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;
use Illuminate\Contracts\Redis\Connection as RedisConnection;
use Illuminate\Database\ConnectionInterface;

/**
 * Chantier 5, Lot 6 (D-065) — `App\Domain\Inventory\Services\LamportCounter`
 * est retirée : `RecordStockMovementAction` s'appuie désormais sur le
 * service unifié `LamportClock` (Redis + repli Postgres), comme
 * Chambres/Réservations/Maintenance. Ce fichier ne teste plus
 * `LamportCounter` (supprimée) — seul le comportement propre à ce
 * domaine (persistance de `lamport_seq` sur `stock_movements`)
 * survit ici ; l'incrémentation elle-même est déjà couverte ailleurs
 * pour les autres domaines qui partagent `LamportClock`.
 */
beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");

    // Même patron que MaintenanceSyncTest — `LamportClock` est
    // `final`, adossée à un redis/db factices déterministes plutôt
    // qu'un double Mockery impossible à injecter.
    $counter = 0;
    $redis = Mockery::mock(RedisConnection::class);
    $redis->shouldReceive('incr')->andReturnUsing(function () use (&$counter): int {
        return ++$counter;
    });
    $redis->shouldReceive('get')->andReturnNull();
    $redis->shouldReceive('set')->andReturnNull();
    $redis->shouldReceive('incrby')->andReturnUsing(function (string $key, int $by) use (&$counter): int {
        $counter += $by;
        return $counter;
    });
    // La première incrémentation renvoie 1 — `LamportClock` déclenche
    // alors son chemin de récupération à froid (hydratation Postgres,
    // `db->table('lamport_counters')->where(...)->where(...)->value(...)`)
    // qu'il faut simuler jusqu'au bout de la chaîne fluide.
    $queryBuilder = Mockery::mock(\Illuminate\Database\Query\Builder::class);
    $queryBuilder->shouldReceive('where')->andReturnSelf();
    $queryBuilder->shouldReceive('value')->andReturnNull();
    $db = Mockery::mock(ConnectionInterface::class);
    $db->shouldReceive('table')->andReturn($queryBuilder);
    $this->app->instance(LamportClock::class, new LamportClock('test-lamport', $db, $redis));
});

afterEach(function (): void {
    Mockery::close();
});

it('persists a strictly increasing lamport_seq on stock_movements', function (): void {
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
            stock_operation_id: (string) \Illuminate\Support\Str::uuid(),
        ));
    $m2 = app(RecordStockMovementAction::class)
        ->execute(new RecordStockMovementInput(
            establishment_id: $est->id,
            stock_item_id: $item->id,
            warehouse_id: $wh->id,
            type: StockMovementType::PURCHASE_RECEIPT,
            quantity: '3',
            unit_cost: '1.0000',
            stock_operation_id: (string) \Illuminate\Support\Str::uuid(),
        ));

    expect((int) $m1->lamport_seq)->toBe(1);
    expect((int) $m2->lamport_seq)->toBe(2);
    expect((int) $m2->lamport_seq)->toBeGreaterThan((int) $m1->lamport_seq);
});

it('honours a client-supplied lamport_seq from an offline terminal', function (): void {
    $group = Group::factory()->create();
    $est = Establishment::factory()->create(['group_id' => $group->id]);
    $wh = StockWarehouseFactory::new()->kitchen()->create(['establishment_id' => $est->id]);
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $est->id,
        'default_warehouse_id' => $wh->id,
    ]);

    $m = app(RecordStockMovementAction::class)
        ->execute(new RecordStockMovementInput(
            establishment_id: $est->id,
            stock_item_id: $item->id,
            warehouse_id: $wh->id,
            type: StockMovementType::PURCHASE_RECEIPT,
            quantity: '5',
            unit_cost: '1.0000',
            stock_operation_id: (string) \Illuminate\Support\Str::uuid(),
            created_offline: true,
            lamport_seq: 42,
        ));

    expect((int) $m->lamport_seq)->toBe(42);
    expect($m->created_offline)->toBeTrue();
});
