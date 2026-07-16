<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hotfix — the original `2026_07_15_210001_create_reservation_lines_table`
 * migration forgot to add the `deleted_at` column even though the
 * ReservationLine model uses the `SoftDeletes` trait. Without this
 * column, every Eloquent query that goes through the `BelongsToTenant`
 * scope appends `where ... and "reservation_lines"."deleted_at" is null`
 * — which makes Postgres fail with `column ... does not exist`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation_lines', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('reservation_lines', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
