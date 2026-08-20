<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 33 — Achats (Purchasing) — tables foundation.
 *
 * Cycle complet: Demande → BC → Réception → Facture → 3-way match →
 * Approbation → Paiement. Toutes les tables RLS via ADR-0002.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ============================================================
        // 1. Suppliers — annuaire fournisseurs
        // ============================================================
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('code', 32);
            $table->string('name', 128);
            $table->string('legal_name', 255)->nullable();
            $table->string('tax_id', 64)->nullable(); // SIRET / VAT number
            $table->string('contact_name', 128)->nullable();
            $table->string('email', 128)->nullable();
            $table->string('phone', 32)->nullable();
            $table->json('address')->nullable();
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->string('currency', 3)->default('EUR');
            $table->string('preferred_language', 8)->default('fr');
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        // ============================================================
        // 2. Purchase requests — demandes internes
        // ============================================================
        Schema::create('purchase_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('number', 32)->index();
            $table->uuid('department_id')->nullable();
            $table->string('status', 24)->default('DRAFT')->index(); // DRAFT | PENDING_APPROVAL | APPROVED | REJECTED | CONVERTED | CANCELLED
            $table->uuid('requested_by')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->uuid('rejected_by')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->uuid('converted_to_po_id')->nullable();
            $table->decimal('total_estimated', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->text('justification')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'number']);
        });

        // ============================================================
        // 3. Purchase request lines
        // ============================================================
        Schema::create('purchase_request_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // HOTFIX Sprint A2 — denormalised establishment_id.
            $table->uuid('establishment_id')->index();
            $table->uuid('request_id')->index();
            $table->uuid('stock_item_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 16)->default('UNIT');
            $table->decimal('estimated_unit_cost', 12, 4)->default(0);
            $table->decimal('estimated_total', 12, 2);
            $table->uuid('preferred_supplier_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('request_id')
                ->references('id')->on('purchase_requests')
                ->cascadeOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->nullOnDelete();
        });

        // ============================================================
        // 4. Purchase orders — bons de commande
        // ============================================================
        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('supplier_id');
            $table->uuid('request_id')->nullable();
            $table->string('number', 32)->index();
            $table->string('supplier_reference', 64)->nullable();
            $table->string('status', 24)->default('DRAFT')->index(); // DRAFT | PENDING_APPROVAL | APPROVED | SENT | PARTIALLY_RECEIVED | FULLY_RECEIVED | INVOICED | CLOSED | CANCELLED
            $table->date('order_date');
            $table->date('expected_delivery_date')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->json('delivery_address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('supplier_id')
                ->references('id')->on('suppliers')
                ->restrictOnDelete();
            $table->foreign('request_id')
                ->references('id')->on('purchase_requests')
                ->nullOnDelete();
            $table->unique(['establishment_id', 'number']);
        });

        // ============================================================
        // 5. Purchase order lines
        // ============================================================
        Schema::create('purchase_order_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // HOTFIX Sprint A2 — denormalised establishment_id.
            $table->uuid('establishment_id')->index();
            $table->uuid('po_id')->index();
            $table->uuid('stock_item_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity_ordered', 12, 3);
            $table->decimal('quantity_received', 12, 3)->default(0);
            $table->string('unit', 16)->default('UNIT');
            $table->decimal('unit_cost', 12, 4);
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->uuid('tax_id')->nullable();
            $table->decimal('line_total', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('po_id')
                ->references('id')->on('purchase_orders')
                ->cascadeOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->nullOnDelete();
        });

        // ============================================================
        // 6. Goods receipts — réceptions
        // ============================================================
        Schema::create('goods_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('po_id');
            $table->string('receipt_number', 32)->index();
            $table->string('status', 24)->default('DRAFT')->index(); // DRAFT | RECEIVED | VALIDATED | CANCELLED
            $table->uuid('received_by')->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->string('delivery_note_ref', 64)->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->uuid('validated_by')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('po_id')
                ->references('id')->on('purchase_orders')
                ->restrictOnDelete();
            $table->unique(['establishment_id', 'receipt_number']);
        });

        // ============================================================
        // 7. Goods receipt lines
        // ============================================================
        Schema::create('goods_receipt_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            // HOTFIX Sprint A2 — denormalised establishment_id.
            $table->uuid('establishment_id')->index();
            $table->uuid('receipt_id')->index();
            $table->uuid('po_line_id');
            $table->uuid('stock_item_id')->nullable();
            $table->uuid('warehouse_id');
            $table->decimal('quantity_received', 12, 3);
            $table->decimal('unit_cost', 12, 4);
            $table->decimal('line_total', 12, 2);
            $table->boolean('accepted')->default(true);
            $table->decimal('refused_qty', 12, 3)->default(0);
            $table->string('refusal_reason', 255)->nullable();
            $table->string('lot_reference', 64)->nullable();
            $table->date('expiry_date')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('receipt_id')
                ->references('id')->on('goods_receipts')
                ->cascadeOnDelete();
            $table->foreign('po_line_id')
                ->references('id')->on('purchase_order_lines')
                ->restrictOnDelete();
            $table->foreign('stock_item_id')
                ->references('id')->on('stock_items')
                ->nullOnDelete();
            $table->foreign('warehouse_id')
                ->references('id')->on('stock_warehouses')
                ->restrictOnDelete();
        });

        // ============================================================
        // 8. Supplier invoices — factures fournisseurs
        // ============================================================
        Schema::create('supplier_invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('supplier_id');
            $table->uuid('po_id')->nullable();
            $table->string('invoice_number', 64)->index();
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->string('status', 24)->default('PENDING_MATCH')->index(); // PENDING_MATCH | THREE_WAY_MATCHED | TWO_WAY_MATCHED | DISPUTED | APPROVED | PAID | CANCELLED
            $table->timestamp('matched_at')->nullable();
            $table->uuid('matched_by')->nullable();
            $table->json('match_variances')->nullable();
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->uuid('paid_by')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->uuid('document_id')->nullable(); // Module 39
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('supplier_id')
                ->references('id')->on('suppliers')
                ->restrictOnDelete();
            $table->foreign('po_id')
                ->references('id')->on('purchase_orders')
                ->nullOnDelete();
        });

        // ============================================================
        // 9. RLS — toutes les tables
        // ============================================================
        $tables = [
            'suppliers',
            'purchase_requests',
            'purchase_request_lines',
            'purchase_orders',
            'purchase_order_lines',
            'goods_receipts',
            'goods_receipt_lines',
            'supplier_invoices',
        ];
        foreach ($tables as $table) {
            $this->enableRls($table);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_invoices');
        Schema::dropIfExists('goods_receipt_lines');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_request_lines');
        Schema::dropIfExists('purchase_requests');
        Schema::dropIfExists('suppliers');
    }

    private function enableRls(string $table): void
    {
        DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
        DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        DB::statement("
            CREATE POLICY tenant_isolation ON {$table}
            USING (establishment_id = current_setting('app.current_establishment_id', true)::uuid)
            WITH CHECK (establishment_id = current_setting('app.current_establishment_id', true)::uuid)
        ");
    }
};
