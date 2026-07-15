<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Integration incidents: append-only event log for integration failures
 * and significant operational events. Partitioned monthly by `occurred_at`
 * for retention/archival management, per AGENTS.md spec.
 *
 * RLS policy applied to the parent; child partitions inherit it.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Create the parent as a partitioned table. The PRIMARY KEY must
        // include the partition key (occurred_at) per Postgres rules.
        // Note: Schema::create (Blueprint) does not support PARTITION BY,
        // so we use raw DDL for the table itself. Indexes + FK are added
        // via DB::statement as well since they must live on the parent.
        DB::statement(<<<'SQL'
            CREATE TABLE integration_incidents (
                id uuid NOT NULL,
                integration_id uuid NOT NULL,
                establishment_id uuid NOT NULL,
                severity varchar(16) NOT NULL,
                event_type varchar(64) NOT NULL,
                message varchar(512) NOT NULL,
                http_code integer NULL,
                provider_code varchar(64) NULL,
                context jsonb NULL,
                occurred_at timestamp NOT NULL,
                resolved_at timestamp NULL,
                created_at timestamp DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id, occurred_at)
            ) PARTITION BY RANGE (occurred_at);
        SQL);

        // Foreign key on the parent — Postgres will propagate it to all
        // current and future partitions.
        DB::statement(<<<'SQL'
            ALTER TABLE integration_incidents
                ADD CONSTRAINT integration_incidents_integration_id_foreign
                FOREIGN KEY (integration_id) REFERENCES integrations(id) ON DELETE CASCADE;
        SQL);

        // Indexes on the parent (inherited by partitions).
        DB::statement('CREATE INDEX integration_incidents_integration_id_occurred_at_index ON integration_incidents (integration_id, occurred_at)');
        DB::statement('CREATE INDEX integration_incidents_establishment_id_occurred_at_index ON integration_incidents (establishment_id, occurred_at)');
        DB::statement('CREATE INDEX integration_incidents_severity_occurred_at_index ON integration_incidents (severity, occurred_at)');
        DB::statement('CREATE INDEX integration_incidents_resolved_at_index ON integration_incidents (resolved_at)');

        // RLS — safe policy: bypass_rls clause + , true on current_setting
        DB::statement('ALTER TABLE integration_incidents ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE integration_incidents FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON integration_incidents
                FOR ALL USING (
                    establishment_id = current_setting('app.current_establishment_id', true)::uuid
                    OR current_setting('app.bypass_rls', true) = 'true'
                );
        SQL);
        DB::statement('GRANT SELECT, INSERT ON integration_incidents TO app_user');
        // Revoke UPDATE and DELETE — incidents are append-only
        DB::statement('REVOKE UPDATE, DELETE ON integration_incidents FROM app_user');

        // Create an initial partition for the current month. The
        // schema used matches the pattern from the audit: YYYY_MM.
        $yearMonth = now()->format('Y_m');
        DB::statement("CREATE TABLE IF NOT EXISTS integration_incidents_{$yearMonth} PARTITION OF integration_incidents FOR VALUES FROM ('{$yearMonth}-01') TO ('{$yearMonth}-01'::date + INTERVAL '1 month')");
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON integration_incidents');
        // Drop the parent (CASCADE drops all partitions and the FK).
        Schema::dropIfExists('integration_incidents');
    }
};
