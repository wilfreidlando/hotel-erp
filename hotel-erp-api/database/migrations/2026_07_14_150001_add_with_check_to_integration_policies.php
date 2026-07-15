<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * B-2 (qa-tester audit): Add WITH CHECK clause to 3 Integration policies
 * that previously had only USING. Without WITH CHECK, a policy FOR ALL
 * filters SELECT/DELETE/UPDATE but does NOT validate INSERT/UPDATE — a
 * client authenticated as tenant-A could insert or update rows tagged
 * with tenant-B.
 *
 * Fix: drop and recreate the 3 policies with a WITH CHECK clause
 * identical to the USING clause (tenant isolation + bypass_rls escape).
 *
 * Idempotent: DROP POLICY IF EXISTS + CREATE POLICY.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. integrations
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON integrations');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integrations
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

        // 2. integration_configs
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON integration_configs');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integration_configs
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

        // 3. integration_incidents (append-only — INSERT/SELECT only, but
        // the policy itself is FOR ALL to be consistent with parent table)
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON integration_incidents');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integration_incidents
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
    }

    public function down(): void
    {
        // Restore the previous policies (FOR ALL, USING only) on rollback.
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON integrations');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integrations
                FOR ALL USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON integration_configs');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integration_configs
                FOR ALL USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON integration_incidents');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integration_incidents
                FOR ALL USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
    }
};
