<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * P2 V1 — Module 5 integration child tables RLS (qa-tester audit).
 *
 * Three child tables of the `integrations` bounded context that
 * were added in 2026_07_14_000010_extend_integrations_with_credentials_and_webhooks.php
 * and never received any RLS policy:
 *
 *   - integration_api_credentials : per-tenant encrypted storage
 *                                  of third-party API keys, OAuth
 *                                  tokens, merchant ids.
 *   - integration_webhooks        : outbound event subscriptions
 *                                  (target URL, HMAC secret, …).
 *   - integration_health_checks   : rolling log of TestConnection
 *                                  results.
 *
 * All three are tenant-scoped (carry an `establishment_id` FK),
 * so the standard pattern applies directly. The parent tables
 * `integrations`, `integration_configs` and `integration_incidents`
 * already had their policies patched in 2026_07_14_150001 — these
 * three are the last exposed surface of the bounded context.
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
        'integration_api_credentials',
        'integration_webhooks',
        'integration_health_checks',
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
