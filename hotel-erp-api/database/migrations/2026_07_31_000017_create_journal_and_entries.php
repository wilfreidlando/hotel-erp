<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * M32 — Accounting journals (VE / AC / BA / CA / OD) + entries +
 * letterings.
 *
 * Vol.1 §Module 32 — journal, grand livre, lettrage.
 * Money is sacred → debit_cents + credit_cents are BIGINT (no float).
 *
 * RLS + FORCE + bypass, parity with the rest of the codebase.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_journals', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->string('code', 16); // VE / AC / BA / CA / OD
            $table->string('label', 128);
            $table->string('type', 16); // SALES | PURCHASES | BANK | CASH | OD
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->unique(['establishment_id', 'code']);
        });

        Schema::create('accounting_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('journal_id');
            $table->uuid('account_id');
            // Hot-fix (Sprint 4 pattern): self-FK on reverses_entry_id added
            // AFTER the CREATE so the PK is committed.
            $table->bigInteger('debit_cents');
            $table->bigInteger('credit_cents');
            $table->date('entry_date');
            $table->string('document_ref', 128)->nullable();
            $table->string('label', 255);
            $table->boolean('validated')->default(false);
            $table->uuid('validated_by_user_id')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->uuid('reverses_entry_id')->nullable();
            $table->string('source_module', 32)->nullable(); // M30_BILLING | M33_PURCHASING | M40_ACCOUNTING ...
            $table->uuid('source_id')->nullable();
            $table->smallInteger('fiscal_year');
            $table->tinyInteger('fiscal_month');
            $table->bigInteger('lamport_seq')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('journal_id')
                ->references('id')->on('accounting_journals')
                ->cascadeOnDelete();
            $table->foreign('account_id')
                ->references('id')->on('chart_of_accounts')
                ->restrictOnDelete();
            $table->index(['establishment_id', 'journal_id', 'entry_date']);
            $table->index(['establishment_id', 'account_id', 'entry_date']);
            $table->index(['establishment_id', 'fiscal_year', 'fiscal_month']);
        });

        // Self-FK on reverses_entry_id (correction lines).
        Schema::table('accounting_entries', function (Blueprint $table) {
            $table->foreign('reverses_entry_id')
                ->references('id')->on('accounting_entries')
                ->nullOnDelete();
        });

        Schema::create('accounting_letterings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('establishment_id');
            $table->uuid('account_id');
            $table->uuid('entry_id');
            $table->timestamp('matched_at');
            $table->boolean('partial')->default(false);
            $table->bigInteger('residual_cents')->default(0);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->foreign('establishment_id')
                ->references('id')->on('establishments')
                ->cascadeOnDelete();
            $table->foreign('account_id')
                ->references('id')->on('chart_of_accounts')
                ->restrictOnDelete();
            $table->foreign('entry_id')
                ->references('id')->on('accounting_entries')
                ->cascadeOnDelete();
            $table->index(['establishment_id', 'account_id']);
        });

        // RLS + FORCE + bypass on the three tables.
        foreach (['accounting_journals', 'accounting_entries', 'accounting_letterings'] as $table) {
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
        Schema::dropIfExists('accounting_letterings');
        Schema::dropIfExists('accounting_entries');
        Schema::dropIfExists('accounting_journals');
    }
};
