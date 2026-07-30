<?php

declare(strict_types=1);

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Purchasing\Actions\CreateGoodsReceiptAction;
use App\Domain\Purchasing\Actions\CreatePurchaseOrderAction;
use App\Domain\Purchasing\Actions\CreatePurchaseRequestAction;
use App\Domain\Purchasing\Actions\CreateSupplierAction;
use App\Domain\Purchasing\Actions\CreateSupplierInvoiceAction;
use App\Domain\Purchasing\Actions\Inputs\CreateGoodsReceiptInput;
use App\Domain\Purchasing\Actions\Inputs\CreatePurchaseOrderInput;
use App\Domain\Purchasing\Actions\Inputs\CreatePurchaseRequestInput;
use App\Domain\Purchasing\Actions\Inputs\CreateSupplierInvoiceInput;
use App\Domain\Purchasing\Actions\ThreeWayMatchAction;
use App\Domain\Purchasing\Enums\PurchaseOrderStatus;
use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Actions\RecordStockMovementAction;
use App\Domain\Inventory\Actions\Inputs\RecordStockMovementInput;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('runs the full purchase cycle end-to-end with idempotent 3-way match', function (): void {
    $group = Group::factory()->create();
    $est = Establishment::factory()->create(['group_id' => $group->id]);
    $wh = StockWarehouseFactory::new()->kitchen()->create(['establishment_id' => $est->id]);
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $est->id,
        'default_warehouse_id' => $wh->id,
    ]);
    $supplier = \App\Domain\Purchasing\Models\Supplier::create([
        'id' => \App\Support\Ids\UuidV7::generate(),
        'establishment_id' => $est->id,
        'code' => 'SUP-TEST',
        'name' => 'Test Supplier',
        'payment_terms_days' => 30,
        'currency' => 'EUR',
        'is_active' => true,
    ]);

    // PR → PO → Receipt → Invoice → 3-way match.
    $pr = app(CreatePurchaseRequestAction::class)
        ->execute(new CreatePurchaseRequestInput(
            establishment_id: $est->id,
            department_id: null,
            lines: [['stock_item_id' => $item->id, 'description' => $item->name, 'quantity' => '20', 'estimated_unit_cost' => '5.0000']],
        ), 'user-1');
    expect($pr->number)->toStartWith('PR-');

    $po = app(CreatePurchaseOrderAction::class)
        ->execute(new CreatePurchaseOrderInput(
            establishment_id: $est->id,
            supplier_id: $supplier->id,
            order_date: '2026-07-30',
            lines: [['stock_item_id' => $item->id, 'description' => $item->name, 'quantity_ordered' => '20', 'unit' => 'UNIT', 'unit_cost' => '5.00']],
        ), 'user-1');
    expect($po->number)->toStartWith('PO-');
    $po->update(['status' => PurchaseOrderStatus::SENT->value]);

    $po->load('lines');
    $receipt = app(CreateGoodsReceiptAction::class)
        ->execute(new CreateGoodsReceiptInput(
            establishment_id: $est->id,
            po_id: $po->id,
            lines: [['po_line_id' => $po->lines->first()->id, 'warehouse_id' => $wh->id, 'quantity_received' => '20', 'unit_cost' => '5.00']],
        ), 'user-1');
    expect($receipt->receipt_number)->toStartWith('GR-');

    // Stock has been updated.
    $level = \App\Domain\Inventory\Models\StockLevel::query()
        ->where('stock_item_id', $item->id)
        ->first();
    expect((float) $level->quantity_on_hand)->toBe(20.0);

    $invoice = app(CreateSupplierInvoiceAction::class)
        ->execute(new CreateSupplierInvoiceInput(
            establishment_id: $est->id,
            supplier_id: $supplier->id,
            po_id: $po->id,
            invoice_number: 'INV-001',
            invoice_date: '2026-07-30',
            due_date: '2026-08-30',
            subtotal: '100.00',
            tax_total: '0.00',
            total: '100.00',
        ), 'user-1');

    // 3-way match — first call succeeds.
    $matched = app(ThreeWayMatchAction::class)
        ->execute($invoice->id, 'manager-1', 'idem-key-1');
    expect($matched->status)->toBe(SupplierInvoiceStatus::THREE_WAY_MATCHED);

    // 3-way match — second call with SAME idempotency key returns
    // the cached result (no error, no state change).
    $matchedAgain = app(ThreeWayMatchAction::class)
        ->execute($invoice->id, 'manager-1', 'idem-key-1');
    expect($matchedAgain->id)->toBe($matched->id);
    expect($matchedAgain->status)->toBe(SupplierInvoiceStatus::THREE_WAY_MATCHED);
});

it('throws THREE_WAY_MATCH_FAILED on a price discrepancy (no idempotency cache)', function (): void {
    $group = Group::factory()->create();
    $est = Establishment::factory()->create(['group_id' => $group->id]);
    $item = StockItemFactory::new()->food()->create(['establishment_id' => $est->id]);
    $supplier = \App\Domain\Purchasing\Models\Supplier::create([
        'id' => \App\Support\Ids\UuidV7::generate(),
        'establishment_id' => $est->id,
        'code' => 'SUP-TEST',
        'name' => 'Test Supplier',
        'payment_terms_days' => 30,
        'currency' => 'EUR',
        'is_active' => true,
    ]);

    $po = \App\Domain\Purchasing\Models\PurchaseOrder::create([
        'id' => \App\Support\Ids\UuidV7::generate(),
        'establishment_id' => $est->id,
        'supplier_id' => $supplier->id,
        'number' => 'PO-FAILED-1',
        'status' => 'SENT',
        'order_date' => '2026-07-30',
        'subtotal' => 100.0,
        'tax_total' => 0,
        'total' => 100.0,
        'currency' => 'EUR',
        'payment_terms_days' => 30,
        'created_by' => 'user-1',
    ]);

    $invoice = app(CreateSupplierInvoiceAction::class)
        ->execute(new CreateSupplierInvoiceInput(
            establishment_id: $est->id,
            supplier_id: $supplier->id,
            po_id: $po->id,
            invoice_number: 'INV-DISPUTE',
            invoice_date: '2026-07-30',
            due_date: '2026-08-30',
            subtotal: '200.00', // Massive discrepancy
            tax_total: '0.00',
            total: '200.00',
        ), 'user-1');

    expect(fn () => app(ThreeWayMatchAction::class)
        ->execute($invoice->id, 'manager-1', 'idem-key-X'))
        ->toThrow(\App\Domain\Purchasing\Exceptions\ThreeWayMatchFailedException::class);

    // After a failed match, a retry with the same idempotency key
    // should still throw (not return a cached result).
    expect(fn () => app(ThreeWayMatchAction::class)
        ->execute($invoice->id, 'manager-1', 'idem-key-X'))
        ->toThrow(\App\Domain\Purchasing\Exceptions\ThreeWayMatchFailedException::class);
});
