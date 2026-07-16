<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 30 — Facturation + Module 31 — Caisse.
 *
 * Invoices (split by scope: GLOBAL | ACCOMMODATION | F_B | EXTRAS),
 * credit notes (avoirs), payments (multi-method), city-ledger accounts,
 * cash sessions, and receivables tracking.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('city_ledger_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('partner_id')->index();
            $table->decimal('credit_limit', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('number', 32)->index(); // sequential, per-establishment
            $table->uuid('establishment_id')->index();
            $table->uuid('customer_id')->index();
            $table->string('customer_kind', 16); // GUEST | COMPANY
            $table->string('customer_name', 255);
            $table->text('customer_address')->nullable();
            $table->string('customer_tax_id', 64)->nullable();
            $table->uuid('folio_id')->nullable()->index();
            $table->uuid('reservation_id')->nullable();
            $table->string('scope', 16)->default('GLOBAL'); // GLOBAL | ACCOMMODATION | F_B | EXTRAS
            $table->string('currency', 3)->default('EUR');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->string('status', 24)->default('draft')->index(); // draft|issued|paid|partially_paid|overdue|cancelled|credited
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->uuid('city_ledger_account_id')->nullable();
            $table->uuid('refunds_invoice_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'number']);
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'issued_at']);
            $table->index(['establishment_id', 'due_at']);
        });

        Schema::create('invoice_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('invoice_id')->index();
            $table->string('source', 32)->nullable(); // FolioLineSource
            $table->uuid('source_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 8, 2)->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->json('tax_breakdown')->nullable();
            $table->date('service_date')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('invoice_id')
                ->references('id')->on('invoices')
                ->cascadeOnDelete();
            $table->index(['invoice_id', 'sort_order']);
        });

        Schema::create('invoice_taxes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('invoice_id')->index();
            $table->uuid('tax_id')->nullable();
            $table->string('tax_code', 32);
            $table->string('tax_label', 128);
            $table->decimal('rate', 5, 4);
            $table->decimal('base', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->boolean('is_inclusive')->default(false);
            $table->timestamps();

            $table->foreign('invoice_id')
                ->references('id')->on('invoices')
                ->cascadeOnDelete();
        });

        Schema::create('credit_notes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('number', 32)->index();
            $table->uuid('establishment_id')->index();
            $table->uuid('invoice_id')->index();
            $table->text('reason');
            $table->string('status', 24)->default('draft')->index(); // draft | issued | applied
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('invoice_id')
                ->references('id')->on('invoices')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'number']);
        });

        Schema::create('credit_note_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('credit_note_id')->index();
            $table->uuid('invoice_line_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 8, 2)->default(1);
            $table->decimal('amount', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->foreign('credit_note_id')
                ->references('id')->on('credit_notes')
                ->cascadeOnDelete();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('folio_id')->nullable()->index();
            $table->uuid('invoice_id')->nullable()->index();
            $table->string('method', 16)->index(); // CASH | CARD | BANK_TRANSFER | CHECK | CITY_LEDGER | VOUCHER | ONLINE_GATEWAY
            $table->string('status', 24)->default('captured')->index(); // pending|captured|refunded|voided|failed
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('EUR');
            $table->string('provider_reference', 128)->nullable();
            $table->string('card_brand', 32)->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->uuid('split_invoice_id')->nullable();
            $table->uuid('received_by_user_id')->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->index(['invoice_id', 'method']);
            $table->index(['folio_id', 'method']);
        });

        Schema::create('cash_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('opened_by_user_id');
            $table->timestamp('opened_at')->useCurrent();
            $table->decimal('opening_float', 12, 2);
            $table->decimal('closing_theoretical', 12, 2)->nullable();
            $table->decimal('closing_actual', 12, 2)->nullable();
            $table->decimal('discrepancy', 12, 2)->nullable();
            $table->string('status', 16)->default('open')->index(); // open | closed
            $table->uuid('closed_by_user_id')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
        });

        Schema::create('receivables', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('invoice_id')->index();
            $table->string('customer_name', 255);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('EUR');
            $table->unsignedInteger('days_overdue')->default(0);
            $table->string('status', 24)->default('in_collection')->index(); // in_collection | escalated | written_off | settled
            $table->timestamp('last_reminder_at')->nullable();
            $table->unsignedInteger('reminder_count')->default(0);
            $table->timestamps();

            $table->foreign('invoice_id')
                ->references('id')->on('invoices')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receivables');
        Schema::dropIfExists('cash_sessions');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('credit_note_lines');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('invoice_taxes');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('city_ledger_accounts');
    }
};
