<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 9 — Reservation lines (Vol.1 §Module 9).
 *
 * Each reservation row can carry one or more physical room-nights
 * broken out as a line. The line is the unit of:
 *   - room assignment (one row → one specific room)
 *   - housekeeping (HK gets a line, not the whole reservation)
 *   - maintenance block bypass (a line can be moved to another room)
 *   - per-night pricing breakdown (a line has its own daily total)
 *
 * Why a child table and not a JSONB array on `reservations`?
 *   - Queryable: "show me every line in room 305 next week" is a
 *     one-line index hit, not a JSONB scan.
 *   - Auditable: housekeeping status changes are append-friendly.
 *   - Reportable: revenue-by-line is the shape every BI dashboard
 *     already expects.
 *
 * A reservation with no room assigned yet (DRAFT, PENDING, even
 * CONFIRMED) has lines WITHOUT a `room_id` — assigned at check-in.
 * Same offline-first contract as the parent table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('reservation_id');

            // Optional until check-in
            $table->uuid('room_id')->nullable();
            $table->uuid('room_category_id')->nullable();

            // Per-line guest info (the master reservation may carry
            // the lead guest; child lines carry the actual occupants
            // of the physical room).
            $table->string('guest_full_name', 200)->nullable();
            $table->unsignedTinyInteger('adults')->default(1);
            $table->unsignedTinyInteger('children')->default(0);
            $table->unsignedTinyInteger('infants')->default(0);

            // Per-night dates (a line is one room × one date range)
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->unsignedSmallInteger('nights');

            // Pricing
            $table->decimal('nightly_rate', 10, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');

            // Status of this line (vs the master reservation status):
            //   EXPECTED  — future line, room not assigned yet
            //   ASSIGNED  — room attached, awaiting arrival
            //   IN_HOUSE  — guest physically in the room
            //   DEPARTED  — checked out, housekeeping pending
            //   CANCELLED — line dropped (e.g. early departure)
            //   NO_SHOW   — line no-showed
            $table->string('status', 16)->default('EXPECTED');

            // Housekeeping handover state
            $table->boolean('hk_dirty')->default(false);
            $table->timestamp('hk_completed_at')->nullable();

            // Notes
            $table->text('notes')->nullable();

            // Offline-first
            $table->boolean('created_offline')->default(false);
            $table->string('terminal_id', 64)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->bigInteger('lamport_seq')->default(0);

            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->restrictOnDelete();
            $table->foreign('reservation_id')
                ->references('id')->on('reservations')
                ->cascadeOnDelete();
            $table->foreign('room_id')
                ->references('id')->on('rooms')
                ->nullOnDelete();
            $table->foreign('room_category_id')
                ->references('id')->on('room_categories')
                ->nullOnDelete();

            // Leftmost-prefix indexes (establishment_id first).
            $table->index(['establishment_id', 'reservation_id'], 'idx_reslines_establishment_reservation');
            $table->index(['establishment_id', 'room_id'], 'idx_reslines_establishment_room');
            $table->index(['establishment_id', 'check_in_date'], 'idx_reslines_establishment_checkin');
            $table->index(['establishment_id', 'status'], 'idx_reslines_establishment_status');
            $table->index(['establishment_id', 'lamport_seq'], 'idx_reslines_establishment_lamport');
        });

        DB::statement('ALTER TABLE reservation_lines REPLICA IDENTITY FULL');

        DB::statement('ALTER TABLE reservation_lines ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE reservation_lines FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON reservation_lines
                FOR ALL
                USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON reservation_lines TO app_user');

        DB::statement(<<<'SQL'
            ALTER TABLE reservation_lines
                ADD CONSTRAINT reservation_lines_status_chk CHECK (
                    status IN (
                        'EXPECTED', 'ASSIGNED', 'IN_HOUSE',
                        'DEPARTED', 'CANCELLED', 'NO_SHOW'
                    )
                )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE reservation_lines DROP CONSTRAINT IF EXISTS reservation_lines_status_chk');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON reservation_lines');
        DB::statement('ALTER TABLE reservation_lines DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('reservation_lines');
    }
};
