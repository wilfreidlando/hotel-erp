<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * P2 V1 — Module 3 category-upgrade tables RLS (qa-tester audit).
 *
 * Two tables of the room-category bounded context that lacked any
 * RLS policy and were not covered by the prior B-1 (force RLS on 12
 * tables) migration:
 *
 *   - category_upgrade_rules  (2026_07_14_000008) — defines the
 *                                rules by which a reservation is
 *                                auto-moved to a higher category
 *                                (full → upgrade eligible, etc.).
 *   - room_category_history   (2026_07_14_000009) — append-only log
 *                                of every room-category change
 *                                (price, view, equipment toggles…).
 *
 * Both tables are tenant-scoped (carry an `establishment_id` FK
 * to `establishments`), so the standard pattern applies directly.
 *
 * Idempotent: ENABLE/FORCE is a no-op when already set, GRANT is
 * idempotent, and the policy is recreated via DROP POLICY IF
 * EXISTS + CREATE POLICY.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const TABLES = [
        'category_upgrade_rules',
        'room_category_history',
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
