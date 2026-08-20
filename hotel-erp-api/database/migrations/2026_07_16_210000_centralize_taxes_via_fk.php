<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Centralize taxes — every taxable line item references the configuration
 * `taxes` table via FK rather than hardcoding a `tax_rate` decimal.
 *
 * Why: per cahier des charges §Module 6, taxes are centrally configured
 * per establishment. When VAT changes (e.g. 20% → 21%), the change
 * must propagate from one row, not be hunted across hundreds of items.
 *
 * The old `tax_rate` decimal column is kept as a *snapshot* — captured
 * at the moment a line is added — so historical invoices and sales
 * stay stable when rates change later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_items', function (Blueprint $table): void {
            $table->uuid('tax_id')->nullable()->after('tax_rate');
            $table->foreign('tax_id')->references('id')->on('taxes')->nullOnDelete();
            $table->index('tax_id');
        });

        Schema::table('room_service_items', function (Blueprint $table): void {
            $table->uuid('tax_id')->nullable()->after('tax_rate');
            $table->foreign('tax_id')->references('id')->on('taxes')->nullOnDelete();
            $table->index('tax_id');
        });

        Schema::table('spa_services', function (Blueprint $table): void {
            $table->uuid('tax_id')->nullable()->after('tax_rate');
            $table->foreign('tax_id')->references('id')->on('taxes')->nullOnDelete();
            $table->index('tax_id');
        });

        Schema::table('minibar_inventory_items', function (Blueprint $table): void {
            $table->uuid('tax_id')->nullable()->after('unit_price');
            $table->foreign('tax_id')->references('id')->on('taxes')->nullOnDelete();
            $table->index('tax_id');
        });
    }

    public function down(): void
    {
        Schema::table('minibar_inventory_items', function (Blueprint $table): void {
            $table->dropForeign(['tax_id']);
            $table->dropColumn('tax_id');
        });
        Schema::table('spa_services', function (Blueprint $table): void {
            $table->dropForeign(['tax_id']);
            $table->dropColumn('tax_id');
        });
        Schema::table('room_service_items', function (Blueprint $table): void {
            $table->dropForeign(['tax_id']);
            $table->dropColumn('tax_id');
        });
        Schema::table('pos_items', function (Blueprint $table): void {
            $table->dropForeign(['tax_id']);
            $table->dropColumn('tax_id');
        });
    }
};
