<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add `tax_id` FK to line-item tables that capture a snapshot of the
 * tax at issue time. The decimal `tax_rate` column is kept for
 * historical stability — the FK is the canonical source.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_sale_lines', function (Blueprint $table): void {
            $table->uuid('tax_id')->nullable()->after('tax_rate');
            $table->foreign('tax_id')->references('id')->on('taxes')->nullOnDelete();
        });

        Schema::table('invoice_lines', function (Blueprint $table): void {
            $table->uuid('tax_id')->nullable()->after('tax_rate');
            $table->foreign('tax_id')->references('id')->on('taxes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table): void {
            $table->dropForeign(['tax_id']);
            $table->dropColumn('tax_id');
        });
        Schema::table('pos_sale_lines', function (Blueprint $table): void {
            $table->dropForeign(['tax_id']);
            $table->dropColumn('tax_id');
        });
    }
};
