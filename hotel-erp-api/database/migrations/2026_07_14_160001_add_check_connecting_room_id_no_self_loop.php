<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M-6 (qa-tester audit): Add a CHECK constraint preventing
 * `rooms.connecting_room_id = rooms.id` (self-loop) on connecting rooms.
 *
 * Migration `2026_07_14_000006_extend_rooms_with_operational_fields`
 * added `connecting_room_id` as a nullable UUID without any constraint.
 * Result: a room could be set to connect to itself, which is meaningless
 * and corrupts the floor plan view.
 *
 * Fix: add a CHECK that requires `connecting_room_id IS NULL OR
 * connecting_room_id <> id`. The bidirectional invariant (A→B ⇒ B→A)
 * is enforced at the application layer in ConnectRoomsAction.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Drop any pre-existing constraint to keep this idempotent.
        DB::statement(<<<'SQL'
            ALTER TABLE rooms
                DROP CONSTRAINT IF EXISTS rooms_connecting_room_id_no_self_loop;
        SQL);

        // Guard against the column being absent (older DBs).
        $hasColumn = DB::selectOne(
            "SELECT 1 FROM information_schema.columns
             WHERE table_schema = 'public' AND table_name = 'rooms' AND column_name = 'connecting_room_id'"
        );
        if (! $hasColumn) {
            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE rooms
                ADD CONSTRAINT rooms_connecting_room_id_no_self_loop
                CHECK (connecting_room_id IS NULL OR connecting_room_id <> id);
        SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE rooms
                DROP CONSTRAINT IF EXISTS rooms_connecting_room_id_no_self_loop;
        SQL);
    }
};
