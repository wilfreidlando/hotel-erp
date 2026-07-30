<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;
use Database\Factories\Domain\Establishment\Models\EstablishmentFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    // Bypass RLS for test setup
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('exposes stock items via /inventory/items for the current establishment', function (): void {
    $establishment = EstablishmentFactory::new()->create();
    $warehouse = StockWarehouseFactory::new()->kitchen()->create([
        'establishment_id' => $establishment->id,
    ]);
    $item = StockItemFactory::new()->create([
        'establishment_id' => $establishment->id,
        'default_warehouse_id' => $warehouse->id,
    ]);

    $user = User::factory()->create();
    $user->establishments()->attach($establishment->id);
    Sanctum::actingAs($user);

    $response = $this->getJson("/api/v1/inventory/items?establishment_id={$establishment->id}");
    $response->assertOk();
    $response->assertJsonFragment(['sku' => $item->sku]);
});

it('refuses to create a warehouse with an invalid kind', function (): void {
    $establishment = EstablishmentFactory::new()->create();
    $user = User::factory()->create();
    $user->establishments()->attach($establishment->id);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/inventory/warehouses', [
        'establishment_id' => $establishment->id,
        'code' => 'WH-INVALID',
        'name' => 'Test',
        'kind' => 'NOT_A_KIND',
    ]);

    $response->assertStatus(422);
});

it('returns 404 for stock item not in tenant', function (): void {
    $establishment = EstablishmentFactory::new()->create();
    $user = User::factory()->create();
    $user->establishments()->attach($establishment->id);
    Sanctum::actingAs($user);

    $response = $this->getJson("/api/v1/inventory/items/00000000-0000-0000-0000-000000000000");
    $response->assertStatus(404);
});
