<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module 9 — Reservations master table (Vol.1 §Module 9).
 *
 * The Reservation is the PMS pivot: every operational flow (check-in,
 * check-out, folio, housekeeping, POS, accounting, channel manager)
 * hangs off it. Spec mandates a master/line pattern:
 *
 *   - Reservation.is_master         = TRUE  → a top-level booking
 *   - Reservation.is_master         = FALSE → a "shared stay" attached to
 *                                          another reservation that shares
 *                                          the room nights (group booking)
 *
 * A group booking has one master row and N child rows (one per room /
 * guest). This keeps folio operations simple while preserving
 * per-room/per-guest granularity for housekeeping, maintenance and
 * assignment.
 *
 * State machine is modelled as a CHECK on `status` (the matching
 * {@see ReservationStatus} enum controls transitions in PHP). The
 * legal transitions are:
 *
 *   DRAFT → PENDING → CONFIRMED → GUARANTEED → CHECKED_IN → CHECKED_OUT
 *   plus CANCELLED and NO_SHOW from any non-terminal state.
 *
 * Offline-first columns per AGENTS.md / ADR-0004:
 *   - lamport_seq      : per-establishment scalar counter, LWW tie-break
 *   - created_offline  : was the row authored on an offline terminal?
 *   - terminal_id      : the offline terminal that wrote the row
 *   - synced_at        : last successful upload timestamp
 *   - idempotency_key  : client-generated UUID, dedupe on retry
 *
 * Multi-tenant isolation enforced two ways (ADR-0002):
 *   1. App: BelongsToTenant trait + global scope
 *   2. DB:  ENABLE + FORCE ROW LEVEL SECURITY + WITH CHECK policy
 *
 * Indexes follow the leftmost-prefix rule with establishment_id first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');

            // Master/line self-reference (group bookings)
            $table->uuid('parent_reservation_id')->nullable();
            $table->boolean('is_master')->default(true);

            // Public-facing business key (e.g. RES-2026-00042)
            $table->string('reference', 40);

            // Source
            $table->string('source', 32)->default('DIRECT');   // DIRECT, OTA, BOOKING_ENGINE, AGENT, GROUP
            $table->string('channel', 64)->nullable();          // free-form channel label

            // Guest identity (Module 24 / Module 11 not yet built —
            // we store denormalised fields and a guest_id UUID for
            // forward compat). When Module 24 lands we keep the
            // snapshot fields so cancelled reservations stay readable
            // even if the guest profile is anonymised (RGPD).
            $table->uuid('guest_id')->nullable();
            $table->string('guest_full_name', 200);
            $table->string('guest_email', 200)->nullable();
            $table->string('guest_phone', 40)->nullable();
            $table->string('guest_locale', 8)->default('fr-FR');
            $table->string('guest_country_code', 2)->nullable();

            // Stay window
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->unsignedSmallInteger('nights');

            // Occupancy & pricing
            $table->unsignedTinyInteger('adults')->default(1);
            $table->unsignedTinyInteger('children')->default(0);
            $table->unsignedTinyInteger('infants')->default(0);
            $table->uuid('room_category_id')->nullable();
            $table->uuid('rate_plan_id')->nullable();

            // Money (decimal(12,2) is the spec; currency ISO 4217)
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');

            // Guarantee & status
            $table->string('status', 24)->default('DRAFT');
            $table->string('guarantee_type', 24)->nullable();   // NONE, CARD, DEPOSIT, AGENCY
            $table->string('guarantee_reference', 64)->nullable();
            $table->timestamp('guarantee_taken_at')->nullable();

            // Notes & metadata
            $table->text('special_requests')->nullable();
            $table->jsonb('metadata')->default(DB::raw("'{}'::jsonb"));

            // Audit
            $table->uuid('created_by_user_id')->nullable();
            $table->uuid('confirmed_by_user_id')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->uuid('cancelled_by_user_id')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 200)->nullable();

            // Offline-first columns
            $table->boolean('created_offline')->default(false);
            $table->string('terminal_id', 64)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->bigInteger('lamport_seq')->default(0);

            // Idempotency (online + offline writes)
            $table->uuid('idempotency_key')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Leftmost-prefix indexes: establishment_id first.
            $table->index(['establishment_id', 'status'], 'idx_reservations_establishment_status');
            $table->index(['establishment_id', 'check_in_date'], 'idx_reservations_establishment_checkin');
            $table->index(['establishment_id', 'lamport_seq'], 'idx_reservations_establishment_lamport');
            $table->index(['establishment_id', 'guest_id'], 'idx_reservations_establishment_guest');
            $table->index(['establishment_id', 'check_out_date'], 'idx_reservations_establishment_checkout');
            $table->index(['parent_reservation_id'], 'idx_reservations_parent');

            // Business key — unique per establishment.
            $table->unique(['establishment_id', 'reference'], 'reservations_establishment_reference_unique');

            // Idempotency — when set, must be unique within the tenant.
            $table->unique(['establishment_id', 'idempotency_key'], 'reservations_establishment_idem_unique');
        });

        // FK constraints are declared AFTER the table is created so
        // Postgres resolves the primary key + unique constraints correctly.
        // (Declaring them inside Schema::create trips a `foreign_key_mismatch`
        //  on Postgres 16 because the table is in a transitional state.)
        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->restrictOnDelete();
            $table->foreign('parent_reservation_id')
                ->references('id')->on('reservations')
                ->nullOnDelete();
            $table->foreign('rate_plan_id')
                ->references('id')->on('rate_plans')
                ->nullOnDelete();
            $table->foreign('room_category_id')
                ->references('id')->on('room_categories')
                ->nullOnDelete();
        });

        // Required by PowerSync logical replication (ADR-0004).
        DB::statement('ALTER TABLE reservations REPLICA IDENTITY FULL');

        // Tenant RLS — ENABLE + FORCE + WITH CHECK (canonical pattern).
        DB::statement('ALTER TABLE reservations ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE reservations FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON reservations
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON reservations TO app_user');

        // State-machine guard at the DB level. The PHP enum is the
        // source of truth; this constraint is a safety net for any
        // direct SQL write that bypasses the model layer (BI tools,
        // ad-hoc psql sessions during incident response).
        DB::statement(<<<'SQL'
            ALTER TABLE reservations
                ADD CONSTRAINT reservations_status_chk CHECK (
                    status IN (
                        'DRAFT', 'PENDING', 'CONFIRMED', 'GUARANTEED',
                        'CHECKED_IN', 'CHECKED_OUT',
                        'CANCELLED', 'NO_SHOW'
                    )
                )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_status_chk');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON reservations');
        DB::statement('ALTER TABLE reservations DISABLE ROW LEVEL SECURITY');
        Schema::dropIfExists('reservations');
    }
};
