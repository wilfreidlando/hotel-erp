<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint B1 — HOTFIX-CHECKLIST.md#c1.
 *
 * The Folio is the operational aggregate of a guest's stay. It
 * consolidates every charge (room rate, room service, minibar, spa,
 * parking, etc.) and every payment, then closes to a final invoice
 * at check-out. Before this migration, the schema had `folio_id`
 * foreign keys on `payments`, `pos_sales`, `spa_bookings`, etc., but
 * NO `folios` table — every query against those columns crashed at
 * runtime. This migration creates the missing aggregate.
 *
 * Design notes:
 *  - `id` is UUID v7 (ADR-0003).
 *  - `balance_cents` is BIGINT — never FLOAT. Money is sacred.
 *  - `lamport_seq` enables offline-first LWW sync (ADR-0004).
 *  - RLS is FORCEd with a bypass clause (parallel to the Sprint 4
 *    inventory tables — see migration 2026_07_30_000008).
 *  - `folio_charges` is append-only (no UPDATE in business logic);
 *    we still add `updated_at`/`deleted_at` for symmetry with the
 *    Laravel SoftDeletes pattern but expect no rows in practice.
 *  - `folio_payments` is a junction to the existing `payments`
 *    table (HOTFIX-CHECKLIST.md#c1: a payment MUST be a real
 *    Payment row before it shows up on a folio).
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── 1. folios ─────────────────────────────────────────────────────
        Schema::create('folios', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('reservation_id');
            $table->uuid('guest_id');
            $table->string('status', 16)->default('OPEN')->index();
            $table->string('currency', 3)->default('EUR');
            $table->bigInteger('balance_cents')->default(0);
            $table->timestamp('opened_at')->useCurrent();
            $table->uuid('opened_by_user_id');
            $table->timestamp('closed_at')->nullable();
            $table->uuid('closed_by_user_id')->nullable();
            // Offline-first support (ADR-0004) — LWW.
            $table->bigInteger('lamport_seq')->default(0);
            $table->boolean('created_offline')->default(false);
            $table->uuid('terminal_id')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('reservation_id')
                ->references('id')->on('reservations')
                ->cascadeOnDelete();
            $table->foreign('guest_id')
                ->references('id')->on('guests')
                ->restrictOnDelete();
            $table->foreign('opened_by_user_id')
                ->references('id')->on('users')
                ->restrictOnDelete();
            $table->foreign('closed_by_user_id')
                ->references('id')->on('users')
                ->nullOnDelete();
            $table->index(['establishment_id', 'status']);
            $table->index(['establishment_id', 'opened_at']);
            $table->unique(['establishment_id', 'reservation_id'], 'folios_est_reservation_unique');
        });

        // ─── 2. folio_charges ─────────────────────────────────────────────
        Schema::create('folio_charges', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('folio_id');
            $table->uuid('pos_sale_line_id')->nullable();
            $table->uuid('reservation_line_id')->nullable();
            $table->uuid('spa_booking_id')->nullable();
            $table->uuid('minibar_consumption_id')->nullable();
            $table->uuid('service_order_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 12, 3)->default(1);
            $table->bigInteger('unit_price_cents');
            $table->bigInteger('total_cents');
            $table->uuid('tax_id')->nullable();
            $table->timestamp('occurred_at')->useCurrent();
            $table->uuid('posted_by_user_id');
            $table->string('source', 32)->nullable(); // ROOM_CHARGE | POS | SPA | MINIBAR | ROOM_SERVICE | MANUAL
            $table->string('source_reference', 128)->nullable();
            $table->bigInteger('lamport_seq')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('folio_id')
                ->references('id')->on('folios')
                ->cascadeOnDelete();
            $table->foreign('posted_by_user_id')
                ->references('id')->on('users')
                ->restrictOnDelete();
            $table->index(['folio_id']);
            $table->index(['establishment_id', 'occurred_at']);
        });

        // ─── 3. folio_payments (junction with `payments`) ────────────────
        Schema::create('folio_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('folio_id');
            $table->uuid('payment_id');
            $table->bigInteger('amount_cents');
            $table->string('currency', 3)->default('EUR');
            $table->timestamp('posted_at')->useCurrent();
            $table->uuid('posted_by_user_id');
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('folio_id')
                ->references('id')->on('folios')
                ->cascadeOnDelete();
            $table->foreign('payment_id')
                ->references('id')->on('payments')
                ->cascadeOnDelete();
            $table->foreign('posted_by_user_id')
                ->references('id')->on('users')
                ->restrictOnDelete();
            $table->index(['folio_id']);
            $table->index(['establishment_id', 'posted_at']);
        });

        // ─── 4. RLS — bypass clause (parity with Sprint 4) ───────────────
        foreach (['folios', 'folio_charges', 'folio_payments'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement(<<<SQL
                CREATE POLICY tenant_isolation ON {$table}
                USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
                WITH CHECK (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                )
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('folio_payments');
        Schema::dropIfExists('folio_charges');
        Schema::dropIfExists('folios');
    }
};
