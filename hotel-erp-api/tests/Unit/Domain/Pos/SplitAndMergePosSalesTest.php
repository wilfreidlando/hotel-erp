<?php

declare(strict_types=1);

use App\Domain\Pos\Actions\MergePosSalesAction;
use App\Domain\Pos\Actions\SplitPosSaleAction;
use App\Domain\Pos\Actions\Inputs\SplitPosSaleInput;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleLine;
use Database\Factories\Domain\Establishment\Models\EstablishmentFactory;
use Database\Factories\Domain\Pos\Models\PosItemFactory;
use Database\Factories\Domain\Pos\Models\PosTableFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('splits an open sale into two sub-sales', function (): void {
    $establishment = EstablishmentFactory::new()->create();
    $table = PosTableFactory::new()->create([
        'establishment_id' => $establishment->id,
        'status' => 'free',
    ]);
    $item1 = PosItemFactory::new()->create(['establishment_id' => $establishment->id]);
    $item2 = PosItemFactory::new()->create(['establishment_id' => $establishment->id]);

    // Open parent sale
    $parent = app(\App\Domain\Pos\Actions\OpenPosSaleAction::class)
        ->execute(new \App\Domain\Pos\Actions\Inputs\OpenPosSaleInput(
            establishment_id: $establishment->id,
            table_id: $table->id,
            covers: 2,
        ), 'user-1');

    // Add 2 lines
    $line1 = app(\App\Domain\Pos\Actions\AddPosSaleLineAction::class)
        ->execute(new \App\Domain\Pos\Actions\Inputs\AddPosLineInput(
            sale_id: $parent->id,
            item_id: $item1->id,
            quantity: 1,
        ));
    $line2 = app(\App\Domain\Pos\Actions\AddPosSaleLineAction::class)
        ->execute(new \App\Domain\Pos\Actions\Inputs\AddPosLineInput(
            sale_id: $parent->id,
            item_id: $item2->id,
            quantity: 1,
        ));

    // Split
    $result = app(SplitPosSaleAction::class)
        ->execute(new SplitPosSaleInput(
            sale_id: $parent->id,
            splits: [
                ['line_ids' => [$line1->id]],
                ['line_ids' => [$line2->id]],
            ],
        ), 'user-1');

    expect($result['sub_sales'])->toHaveCount(2);
    expect($result['sub_sales'][0]->lines)->toHaveCount(1);
    expect($result['sub_sales'][0]->lines->first()->id)->toBe($line1->id);
    expect($result['sub_sales'][1]->lines->first()->id)->toBe($line2->id);

    // Parent has 0 lines now
    $parent->refresh();
    expect($parent->lines)->toHaveCount(0);
});

it('merges two open sales into one', function (): void {
    $establishment = EstablishmentFactory::new()->create();
    $table1 = PosTableFactory::new()->create([
        'establishment_id' => $establishment->id,
        'status' => 'free',
    ]);
    $table2 = PosTableFactory::new()->create([
        'establishment_id' => $establishment->id,
        'status' => 'free',
    ]);
    $item = PosItemFactory::new()->create(['establishment_id' => $establishment->id]);

    $target = app(\App\Domain\Pos\Actions\OpenPosSaleAction::class)
        ->execute(new \App\Domain\Pos\Actions\Inputs\OpenPosSaleInput(
            establishment_id: $establishment->id,
            table_id: $table1->id,
        ), 'user-1');
    $pivot = app(\App\Domain\Pos\Actions\OpenPosSaleAction::class)
        ->execute(new \App\Domain\Pos\Actions\Inputs\OpenPosSaleInput(
            establishment_id: $establishment->id,
            table_id: $table2->id,
        ), 'user-1');

    app(\App\Domain\Pos\Actions\AddPosSaleLineAction::class)
        ->execute(new \App\Domain\Pos\Actions\Inputs\AddPosLineInput(
            sale_id: $target->id,
            item_id: $item->id,
            quantity: 1,
        ));
    app(\App\Domain\Pos\Actions\AddPosSaleLineAction::class)
        ->execute(new \App\Domain\Pos\Actions\Inputs\AddPosLineInput(
            sale_id: $pivot->id,
            item_id: $item->id,
            quantity: 2,
        ));

    $merged = app(MergePosSalesAction::class)
        ->execute($target->id, $pivot->id, 'user-1');

    expect($merged->lines)->toHaveCount(2);
    expect((float) $merged->total)->toBeGreaterThan(0);

    $pivot->refresh();
    expect($pivot->status)->toBe(PosSale::STATUS_CANCELLED);
});
