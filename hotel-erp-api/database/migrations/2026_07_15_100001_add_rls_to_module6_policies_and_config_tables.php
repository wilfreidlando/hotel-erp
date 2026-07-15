<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * P2 V1 — Module 6 policies + config tables RLS (qa-tester audit).
 *
 * Thirteen tables created in 2026_07_14_000005_create_module6_policies_and_config_tables.php
 * never received any RLS policy. Cross-tenant leak was confirmed by
 * the qa-tester audit: any tenant's user could read or write any
 * other tenant's policy definitions, document sequences, payment
 * methods, supported languages and public holidays.
 *
 * All thirteen tables are tenant-scoped (carry an
 * `establishment_id` FK to `establishments`), so the standard
 * pattern applies uniformly — no subquery shim required here.
 *
 * Tables covered:
 *   - cancellation_policies
 *   - guarantee_policies
 *   - no_show_policies
 *   - modification_policies
 *   - children_policies
 *   - pets_policies
 *   - age_policies
 *   - early_late_policies
 *   - damage_deposit_policies
 *   - document_sequences
 *   - payment_methods
 *   - supported_languages
 *   - public_holidays
 *
 * Idempotent: ENABLE/FORCE on a table that already has it is a
 * no-op, GRANT is idempotent, and the policy is recreated via
 * DROP POLICY IF EXISTS + CREATE POLICY.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const TABLES = [
        'cancellation_policies',
        'guarantee_policies',
        'no_show_policies',
        'modification_policies',
        'children_policies',
        'pets_policies',
        'age_policies',
        'early_late_policies',
        'damage_deposit_policies',
        'document_sequences',
        'payment_methods',
        'supported_languages',
        'public_holidays',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("DROP POLICY IF EXISTS tenant_isolation ON {$table}");
            DB::statement(<<<SQL
                CREATE POLICY tenant_isolation ON {$table}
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
            DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON {$table} TO app_user");
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("DROP POLICY IF EXISTS tenant_isolation ON {$table}");
            DB::statement("ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }
    }
};
