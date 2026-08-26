<?php

declare(strict_types=1);

use App\Domain\Kds\Actions\MirrorRoomServiceLinesToKdsAction;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Services\Models\RoomServiceItem;
use App\Domain\Services\Models\ServiceOrder;
use App\Domain\Services\Models\ServiceOrderLine;
use Database\Factories\Domain\Establishment\Models\EstablishmentFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('mirrors room service lines to pos_sale_lines for KDS routing', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);

    $itemBar = RoomServiceItem::create([
        'establishment_id' => $establishment->id,
        'section' => 'Boissons',
        'station' => 'BAR',
        'name' => 'Bière locale',
        'price' => 1500.0,
        'is_active' => true,
    ]);
    $itemKitchen = RoomServiceItem::create([
        'establishment_id' => $establishment->id,
        'section' => 'Plats',
        'station' => 'KITCHEN',
        'name' => 'Burger maison',
        'price' => 4500.0,
        'is_active' => true,
    ]);
    $itemNoStation = RoomServiceItem::create([
        'establishment_id' => $establishment->id,
        'section' => 'Divers',
        'station' => null,
        'name' => 'Serviette',
        'price' => 0.0,
        'is_active' => true,
    ]);

    $order = ServiceOrder::create([
        'establishment_id' => $establishment->id,
        'reference' => 'RS-2026-001',
        'source' => ServiceOrder::SOURCE_ROOM_SERVICE,
        'status' => ServiceOrder::STATUS_SUBMITTED,
        'channel' => 'STAFF',
        'currency' => 'XAF',
        'room_number' => '204',
        'subtotal' => 6000.0,
        'tax_amount' => 0.0,
        'total' => 6000.0,
    ]);

    ServiceOrderLine::create([
        'order_id' => $order->id,
        'item_id' => $itemBar->id,
        'item_name' => $itemBar->name,
        'unit_price' => $itemBar->price,
        'quantity' => 1,
        'amount' => 1500.0,
        'stock_item_id' => null,
        'sort_order' => 1,
    ]);
    ServiceOrderLine::create([
        'order_id' => $order->id,
        'item_id' => $itemKitchen->id,
        'item_name' => $itemKitchen->name,
        'unit_price' => $itemKitchen->price,
        'quantity' => 1,
        'amount' => 4500.0,
        'stock_item_id' => null,
        'sort_order' => 2,
    ]);
    ServiceOrderLine::create([
        'order_id' => $order->id,
        'item_id' => $itemNoStation->id,
        'item_name' => $itemNoStation->name,
        'unit_price' => $itemNoStation->price,
        'quantity' => 1,
        'amount' => 0.0,
        'stock_item_id' => null,
        'sort_order' => 3,
    ]);

    $count = app(MirrorRoomServiceLinesToKdsAction::class)->execute($order->fresh(['lines']));

    // Two lines have a station (BAR + KITCHEN), one does not.
    expect($count)->toBe(2);

    // The shadow sale is keyed by `mirror:<reference>`.
    $shadow = PosSale::query()->where('reference', 'mirror:'.$order->reference)->first();
    expect($shadow)->not->toBeNull();
    expect($shadow->channel)->toBe('ROOM_SERVICE');
    expect($shadow->status)->toBe(PosSale::STATUS_OPEN);

    $mirrorLines = PosSaleLine::query()->where('sale_id', $shadow->id)->get();
    expect($mirrorLines)->toHaveCount(2);

    $barLine = $mirrorLines->firstWhere('station', 'BAR');
    expect($barLine)->not->toBeNull();
    expect($barLine->item_name)->toBe('Bière locale');
    expect($barLine->notes)->toBe('Chambre 204');
    expect($barLine->status)->toBe('sent_to_kitchen');

    $kitchenLine = $mirrorLines->firstWhere('station', 'KITCHEN');
    expect($kitchenLine)->not->toBeNull();
    expect($kitchenLine->item_name)->toBe('Burger maison');
});

it('is idempotent — re-running produces the same shadow sale', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);
    $item = RoomServiceItem::create([
        'establishment_id' => $establishment->id,
        'section' => 'Plats',
        'station' => 'KITCHEN',
        'name' => 'Plat du jour',
        'price' => 3000.0,
        'is_active' => true,
    ]);
    $order = ServiceOrder::create([
        'establishment_id' => $establishment->id,
        'reference' => 'RS-2026-IDEMPOTENT',
        'source' => ServiceOrder::SOURCE_ROOM_SERVICE,
        'status' => ServiceOrder::STATUS_SUBMITTED,
        'channel' => 'STAFF',
        'currency' => 'XAF',
        'room_number' => '101',
        'subtotal' => 3000.0,
        'tax_amount' => 0.0,
        'total' => 3000.0,
    ]);
    ServiceOrderLine::create([
        'order_id' => $order->id,
        'item_id' => $item->id,
        'item_name' => $item->name,
        'unit_price' => $item->price,
        'quantity' => 1,
        'amount' => 3000.0,
        'stock_item_id' => null,
        'sort_order' => 1,
    ]);

    $action = app(MirrorRoomServiceLinesToKdsAction::class);
    $first = $action->execute($order->fresh(['lines']));
    $second = $action->execute($order->fresh(['lines']));

    expect($first)->toBe(1);
    expect($second)->toBe(1);

    // Only one mirror line (no duplicates).
    expect(PosSaleLine::query()->where('item_sku', ServiceOrderLine::query()->first()->id)->count())->toBe(1);
    expect(PosSale::query()->where('reference', 'mirror:'.$order->reference)->count())->toBe(1);
});

it('does not mirror orders from non-room-service sources', function (): void {
    $establishment = EstablishmentFactory::new()->create(['currency' => 'XAF']);

    $order = ServiceOrder::create([
        'establishment_id' => $establishment->id,
        'reference' => 'LN-2026-001',
        'source' => ServiceOrder::SOURCE_LAUNDRY,
        'status' => ServiceOrder::STATUS_SUBMITTED,
        'channel' => 'STAFF',
        'currency' => 'XAF',
        'room_number' => null,
        'subtotal' => 0.0,
        'tax_amount' => 0.0,
        'total' => 0.0,
    ]);

    $count = app(MirrorRoomServiceLinesToKdsAction::class)->execute($order->fresh(['lines']));
    expect($count)->toBe(0);
    expect(PosSale::query()->where('reference', 'mirror:'.$order->reference)->count())->toBe(0);
});
