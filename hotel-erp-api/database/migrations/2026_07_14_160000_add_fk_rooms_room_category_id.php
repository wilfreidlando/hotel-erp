<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M-5 (qa-tester audit): Add the missing FK on rooms.room_category_id.
 *
 * The original migration `2026_07_12_000018_create_rooms_table` declared
 * `room_category_id` as a nullable UUID with a TODO comment "FK to Module 3;
 * nullable until categories exist" — but the FK was never added in any
 * subsequent migration. Result: a room could reference a non-existent
 * category id without the database raising an error.
 *
 * Fix: add a foreign key constraint with nullOnDelete so deleting a
 * category clears the link (preserves the room).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Validate the FK target exists (no-op migration if it does).
        $exists = DB::selectOne(
            "SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'room_categories'"
        );
        if (! $exists) {
            return; // forward-compat: room_categories not yet created
        }

        // Drop any pre-existing FK to keep this idempotent.
        DB::statement(<<<'SQL'
            ALTER TABLE rooms
                DROP CONSTRAINT IF EXISTS rooms_room_category_id_foreign;
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE rooms
                ADD CONSTRAINT rooms_room_category_id_foreign
                FOREIGN KEY (room_category_id) REFERENCES room_categories(id)
                ON DELETE SET NULL;
        SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE rooms
                DROP CONSTRAINT IF EXISTS rooms_room_category_id_foreign;
        SQL);
    }
};
