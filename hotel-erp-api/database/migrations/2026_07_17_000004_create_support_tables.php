<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 6B-3 — Customer support / ticketing.
 *
 * Two tables:
 *   - `support_tickets` — the conversation root, scoped to a
 *     Group + Establishment (multi-tenant safe). A single ticket
 *     has a status, a priority, a category and SLA tracking fields
 *     (first_response_at, resolved_at). Cross-tenant reads live
 *     on `/platform/support/tickets` (vendor only).
 *   - `support_messages` — the conversation thread. One row per
 *     message, written by either the customer or a vendor staff
 *     member. `is_internal_note = true` flags vendor-only messages
 *     (notes for the team, hidden from the customer).
 *
 * RLS posture: same as every operational table — the
 * `BelongsToTenant` trait + the `ScopeToCurrentEstablishment`
 * middleware enforce the tenant boundary; the `/platform/*`
 * routes bypass RLS for the vendor console.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('establishment_id')->nullable();
            $table->uuid('created_by_user_id');
            $table->uuid('assigned_to_user_id')->nullable();

            $table->string('subject', 256);
            $table->string('category', 32)->default('question');
            // status: open | in_progress | waiting_customer | resolved | closed
            $table->string('status', 32)->default('open');
            // priority: low | normal | high | urgent
            $table->string('priority', 16)->default('normal');

            // SLA tracking (Sprint 6B-3 keeps the data model ready,
            // the actual computation lives in the SupportService —
            // see ADR-0004 for the LWW clock we use to order them).
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_message_at')->nullable();

            $table->jsonb('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->foreign('establishment_id')->references('id')->on('establishments')->nullOnDelete();
            $table->foreign('created_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('assigned_to_user_id')->references('id')->on('users')->nullOnDelete();

            $table->index(['group_id', 'status']);
            $table->index(['establishment_id', 'status']);
            $table->index('assigned_to_user_id');
            $table->index('priority');
        });

        Schema::create('support_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('ticket_id');
            $table->uuid('author_user_id')->nullable(); // null = system / AI bot (future)
            $table->string('author_kind', 16); // 'customer' | 'vendor' | 'system'
            $table->text('body');
            $table->boolean('is_internal_note')->default(false);
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->foreign('ticket_id')->references('id')->on('support_tickets')->cascadeOnDelete();
            $table->foreign('author_user_id')->references('id')->on('users')->nullOnDelete();

            $table->index(['ticket_id', 'created_at']);
            $table->index('author_kind');
        });

        // PG-specific: enable RLS on both tables. The Laravel
        // `BelongsToTenant` trait + the `ScopeToCurrentEstablishment`
        // middleware also do the work, but RLS is the safety net
        // (defense in depth).
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE support_tickets ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE support_tickets FORCE ROW LEVEL SECURITY');
            DB::statement(
                'CREATE POLICY support_tickets_tenant_isolation ON support_tickets '
                . 'USING (establishment_id = current_setting(\'app.current_establishment_id\')::uuid '
                . '      OR current_setting(\'app.bypass_rls\', true) = \'true\')'
            );
            DB::statement('ALTER TABLE support_messages ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE support_messages FORCE ROW LEVEL SECURITY');
            DB::statement(
                'CREATE POLICY support_messages_tenant_isolation ON support_messages '
                . 'USING (EXISTS (SELECT 1 FROM support_tickets t '
                . '        WHERE t.id = support_messages.ticket_id '
                . '          AND (t.establishment_id = current_setting(\'app.current_establishment_id\')::uuid '
                . '               OR current_setting(\'app.bypass_rls\', true) = \'true\')))'
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP POLICY IF EXISTS support_messages_tenant_isolation ON support_messages');
            DB::statement('ALTER TABLE support_messages DISABLE ROW LEVEL SECURITY');
            DB::statement('DROP POLICY IF EXISTS support_tickets_tenant_isolation ON support_tickets');
            DB::statement('ALTER TABLE support_tickets DISABLE ROW LEVEL SECURITY');
        }
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
    }
};
