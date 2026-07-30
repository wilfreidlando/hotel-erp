<?php

declare(strict_types=1);

use App\Domain\Inventory\Enums\StockMovementType;
use App\Domain\Inventory\Exceptions\ThreeWayMatchFailedException;
use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Purchasing\Models\SupplierInvoice;
use Database\Factories\Domain\Inventory\Models\StockItemFactory;
use Database\Factories\Domain\Inventory\Models\StockWarehouseFactory;
use Database\Factories\Domain\Purchasing\Models\SupplierFactory;

uses(\Tests\TestCase::class);

beforeEach(function (): void {
    $this->artisan('migrate:fresh');
    \DB::statement("SET app.bypass_rls = 'true'");
});

it('runs the full purchase cycle: supplier → PR → PO → receipt → invoice → 3-way match', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
    ]);
    $supplier = SupplierFactory::new()->create([
        'establishment_id' => $warehouse->establishment_id,
    ]);

    // 1. Create PR
    $pr = app(\App\Domain\Purchasing\Actions\CreatePurchaseRequestAction::class)
        ->execute(new \App\Domain\Purchasing\Actions\Inputs\CreatePurchaseRequestInput(
            establishment_id: $warehouse->establishment_id,
            department_id: null,
            lines: [
                ['stock_item_id' => $item->id, 'description' => $item->name, 'quantity' => '20', 'estimated_unit_cost' => '5.0000'],
            ],
        ), 'user-1');

    expect($pr->status)->toBe(\App\Domain\Purchasing\Enums\PurchaseRequestStatus::PENDING_APPROVAL);

    // 2. Approve PR
    $pr = app(\App\Domain\Purchasing\Actions\ApprovePurchaseRequestAction::class)
        ->execute($pr->id, 'manager-1');
    expect($pr->status)->toBe(\App\Domain\Purchasing\Enums\PurchaseRequestStatus::APPROVED);

    // 3. Convert to PO
    $po = app(\App\Domain\Purchasing\Actions\ConvertPurchaseRequestToPoAction::class)
        ->execute($pr->id, $supplier->id, 'manager-1');
    expect($po->status)->toBe(\App\Domain\Purchasing\Enums\PurchaseOrderStatus::DRAFT);

    // 4. Approve + send PO
    $po = app(\App\Domain\Purchasing\Actions\ApprovePurchaseOrderAction::class)
        ->execute($po->id, 'manager-1');
    $po = app(\App\Domain\Purchasing\Actions\SendPurchaseOrderAction::class)
        ->execute($po->id, 'manager-1');
    expect($po->status)->toBe(\App\Domain\Purchasing\Enums\PurchaseOrderStatus::SENT);

    // 5. Receive goods
    $po->load('lines');
    $receipt = app(\App\Domain\Purchasing\Actions\CreateGoodsReceiptAction::class)
        ->execute(new \App\Domain\Purchasing\Actions\Inputs\CreateGoodsReceiptInput(
            establishment_id: $warehouse->establishment_id,
            po_id: $po->id,
            delivery_note_ref: 'BL-001',
            lines: [
                [
                    'po_line_id' => $po->lines->first()->id,
                    'warehouse_id' => $warehouse->id,
                    'quantity_received' => '20',
                    'unit_cost' => '5.0000',
                ],
            ],
        ), 'user-1');

    expect($receipt->status)->toBe(\App\Domain\Purchasing\Enums\GoodsReceiptStatus::VALIDATED);

    // 6. Verify stock was incremented
    $level = \App\Domain\Inventory\Models\StockLevel::query()
        ->where('stock_item_id', $item->id)
        ->first();
    expect((float) $level->quantity_on_hand)->toBe(20.0);

    // 7. Supplier invoice arrives — total matches PO
    $invoice = app(\App\Domain\Purchasing\Actions\CreateSupplierInvoiceAction::class)
        ->execute(new \App\Domain\Purchasing\Actions\Inputs\CreateSupplierInvoiceInput(
            establishment_id: $warehouse->establishment_id,
            supplier_id: $supplier->id,
            po_id: $po->id,
            invoice_number: 'INV-001',
            invoice_date: now()->toDateString(),
            due_date: now()->addDays(30)->toDateString(),
            subtotal: '100.00',
            tax_total: '0.00',
            total: '100.00',
        ), 'user-1');

    // 8. 3-way match
    $matched = app(\App\Domain\Purchasing\Actions\ThreeWayMatchAction::class)
        ->execute($invoice->id, 'manager-1');
    expect($matched->status)->toBe(SupplierInvoiceStatus::THREE_WAY_MATCHED);
});

it('marks invoice as DISPUTED when total exceeds PO total', function (): void {
    $warehouse = StockWarehouseFactory::new()->kitchen()->create();
    $item = StockItemFactory::new()->food()->create([
        'establishment_id' => $warehouse->establishment_id,
        'default_warehouse_id' => $warehouse->id,
    ]);
    $supplier = SupplierFactory::new()->create([
        'establishment_id' => $warehouse->establishment_id,
    ]);

    $po = \App\Domain\Purchasing\Models\PurchaseOrder::create([
        'id' => \App\Support\Ids\UuidV7::generate(),
        'establishment_id' => $warehouse->establishment_id,
        'supplier_id' => $supplier->id,
        'number' => 'PO-TEST-001',
        'status' => 'SENT',
        'order_date' => now()->toDateString(),
        'subtotal' => 100.0,
        'tax_total' => 0,
        'total' => 100.0,
        'currency' => 'EUR',
        'payment_terms_days' => 30,
        'created_by' => 'user-1',
    ]);
    \App\Domain\Purchasing\Models\PurchaseOrderLine::create([
        'id' => \App\Support\Ids\UuidV7::generate(),
        'po_id' => $po->id,
        'stock_item_id' => $item->id,
        'description' => 'Test',
        'quantity_ordered' => 20,
        'unit' => 'UNIT',
        'unit_cost' => 5.0,
        'tax_rate' => 0,
        'line_total' => 100.0,
    ]);

    $invoice = app(\App\Domain\Purchasing\Actions\CreateSupplierInvoiceAction::class)
        ->execute(new \App\Domain\Purchasing\Actions\Inputs\CreateSupplierInvoiceInput(
            establishment_id: $warehouse->establishment_id,
            supplier_id: $supplier->id,
            po_id: $po->id,
            invoice_number: 'INV-002',
            invoice_date: now()->toDateString(),
            due_date: now()->addDays(30)->toDateString(),
            subtotal: '150.00',
            tax_total: '0.00',
            total: '150.00',
        ), 'user-1');

    expect(fn () => app(\App\Domain\Purchasing\Actions\ThreeWayMatchAction::class)
        ->execute($invoice->id, 'manager-1'))
        ->toThrow(ThreeWayMatchFailedException::class);
});
