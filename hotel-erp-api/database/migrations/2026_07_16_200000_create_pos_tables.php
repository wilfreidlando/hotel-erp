<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module 19 — POS (Restaurant / Bar) — tables foundation.
 *
 * Floor plan, items catalog, multivente sales with status machine,
 * line items, modifiers tracking. Multivente-first design: every sale
 * is independent and can be settled, transferred to a folio, or
 * cancelled without cross-pollination.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('pos_tables', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->uuid('department_id')->nullable();
            $table->string('section', 64)->nullable()->index();
            $table->string('number', 32);
            $table->unsignedSmallInteger('seats')->default(2);
            // 0-100% position on the floor plan.
            $table->decimal('position_x', 5, 2)->nullable();
            $table->decimal('position_y', 5, 2)->nullable();
            $table->string('status', 24)->default('free')->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->index(['establishment_id', 'number']);
            $table->index(['establishment_id', 'status']);
        });

        Schema::create('pos_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('sku', 64);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('kind', 16)->index(); // DISH | DRINK | OTHER
            $table->string('station', 32)->index();   // KDS routing
            $table->decimal('price', 12, 2);
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->json('allergens')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->time('available_from')->nullable();
            $table->time('available_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'sku']);
        });

        Schema::create('pos_sales', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id')->index();
            $table->string('number', 32)->index();   // R-2026-000123
            $table->uuid('table_id')->nullable();
            $table->uuid('folio_id')->nullable()->index();
            $table->uuid('reservation_id')->nullable();
            $table->uuid('guest_id')->nullable();
            $table->string('guest_name', 128)->nullable();
            $table->unsignedTinyInteger('covers')->default(1);
            $table->string('channel', 16)->default('DIRECT'); // DIRECT | ROOM_CHARGE
            $table->string('status', 24)->default('open')->index(); // open | transferred_to_folio | cancelled | paid
            $table->uuid('server_user_id');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('gratuity_amount', 12, 2)->default(0);
            $table->decimal('tip_amount', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('table_id')
                ->references('id')->on('pos_tables')
                ->nullOnDelete();
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'opened_at']);
        });

        Schema::create('pos_sale_lines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('sale_id')->index();
            $table->uuid('item_id')->nullable();
            $table->string('item_name', 128);
            $table->string('item_sku', 64)->nullable();
            $table->string('station', 32)->nullable();
            $table->decimal('quantity', 8, 2)->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->decimal('tax_rate', 5, 4)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->json('modifiers')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('draft')->index(); // draft|sent_to_kitchen|in_preparation|ready|served|voided
            $table->string('voided_reason', 64)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->uuid('voided_by_user_id')->nullable();
            $table->uuid('comped_by_user_id')->nullable();
            $table->string('comped_reason', 128)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('sale_id')
                ->references('id')->on('pos_sales')
                ->cascadeOnDelete();
            $table->index(['sale_id', 'status']);
        });

        // Discount / comp authorization log (manager discretion trail).
        Schema::create('pos_sale_adjustments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('sale_id')->index();
            $table->uuid('line_id')->nullable();
            $table->string('kind', 16); // DISCOUNT | COMP | GRATUITY | TIP
            $table->decimal('amount', 12, 2);
            $table->string('reason', 255);
            $table->uuid('authorizing_user_id');
            $table->uuid('requested_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('sale_id')
                ->references('id')->on('pos_sales')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_sale_adjustments');
        Schema::dropIfExists('pos_sale_lines');
        Schema::dropIfExists('pos_sales');
        Schema::dropIfExists('pos_items');
        Schema::dropIfExists('pos_tables');
    }
};
