<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Settlement PR #3.2 — `room_service_items.station` for KDS routing.
 *
 * The Room Service catalogue had no `station` column — closes M20-4
 * ("the order is not transmitted in production"). The kitchen display
 * system routes by station (BAR / KITCHEN / PASTRY / BARISTA). The
 * mirror action (`MirrorRoomServiceLinesToKdsAction`) uses this
 * column to decide which KDS screen receives the line.
 *
 * Free-form string column (matches the convention in `pos_items`) —
 * the actual station validation is enforced by
 * `WarehouseKind::fromStation($station)` at consumption time. Adding
 * a CHECK constraint would be tighter but breaks backfill if a
 * tenant has existing rows with an unrecognised value — left to a
 * follow-up if needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('room_service_items', function (Blueprint $table): void {
            $table->string('station', 32)->nullable()->after('section');
        });
    }

    public function down(): void
    {
        Schema::table('room_service_items', function (Blueprint $table): void {
            $table->dropColumn('station');
        });
    }
};
