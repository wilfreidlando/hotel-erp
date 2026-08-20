<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M32 — Chart of Accounts (Plan Comptable Général, PCG).
 *
 * Hierarchy via self-referential parent_id. Two-level index so the
 * treeview can be queried efficiently. Tenant-scoped (RLS + FORCE +
 * bypass, parity with Sprint 4 / C1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 16); // e.g. 706000
            $table->string('label', 128);
            $table->string('type', 16); // ASSET | LIABILITY | INCOME | EXPENSE | EQUITY
            $table->uuid('parent_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            // Self-FK on parent_id added below (Schema::table) — see
            // the inventory migration's hot-fix pattern (Sprint 4).
            $table->unique(['establishment_id', 'code']);
            $table->index(['establishment_id', 'type']);
        });

        // Self-FK added AFTER the CREATE so the PK on `id` is
        // committed when the constraint is checked (Postgres quirk
        // on self-references inside the CREATE callback).
        Schema::table('chart_of_accounts', function (Blueprint $table): void {
            $table->foreign('parent_id')
                ->references('id')->on('chart_of_accounts')
                ->nullOnDelete();
        });

        // RLS + FORCE + bypass — matches the rest of the codebase.
        DB::statement('ALTER TABLE chart_of_accounts ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE chart_of_accounts FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON chart_of_accounts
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

    public function down(): void
    {
        Schema::dropIfExists('chart_of_accounts');
    }
};
