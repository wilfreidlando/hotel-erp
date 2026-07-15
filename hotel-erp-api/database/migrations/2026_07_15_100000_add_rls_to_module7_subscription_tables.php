<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * P2 V1 — Module 7 subscription tables RLS (qa-tester audit).
 *
 * Three tables of the subscription bounded context that lacked any
 * RLS policy, confirmed cross-tenant leak by the qa-tester audit.
 *
 * Coverage:
 *   - subscriptions              : has `establishment_id` — standard policy
 *   - subscription_quota_usages  : child of `subscriptions` via
 *                                  `subscription_id` (no direct
 *                                  `establishment_id` column) — policy
 *                                  joins through the parent
 *   - subscription_invoices      : same as above
 *
 * Both subquery policies are FOR ALL with WITH CHECK identical to
 * USING, plus the `app.bypass_rls` escape hatch — same defensive
 * shape as the direct-column policies elsewhere in the schema.
 *
 * The subquery approach is safe (EXISTS) and indexed
 * (subscriptions.establishment_id is unique because of the
 * one-active-subscription-per-establishment constraint).
 *
 * Idempotent: ALTER TABLE ... ENABLE/FORCE is a no-op when already
 * set, GRANT is idempotent, and the policy is recreated via
 * DROP POLICY IF EXISTS + CREATE POLICY.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ─── subscriptions — direct establishment_id ───────────────────
        DB::statement('ALTER TABLE subscriptions ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE subscriptions FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscriptions');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscriptions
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
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON subscriptions TO app_user');

        // ─── subscription_quota_usages — subquery through parent ──────
        DB::statement('ALTER TABLE subscription_quota_usages ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE subscription_quota_usages FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_quota_usages');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscription_quota_usages
                FOR ALL
                USING (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_quota_usages.subscription_id
                          AND (
                              s.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                )
                WITH CHECK (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_quota_usages.subscription_id
                          AND (
                              s.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                );
        SQL);
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON subscription_quota_usages TO app_user');

        // ─── subscription_invoices — subquery through parent ──────────
        DB::statement('ALTER TABLE subscription_invoices ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE subscription_invoices FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_invoices');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON subscription_invoices
                FOR ALL
                USING (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_invoices.subscription_id
                          AND (
                              s.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                )
                WITH CHECK (
                    EXISTS (
                        SELECT 1 FROM subscriptions s
                        WHERE s.id = subscription_invoices.subscription_id
                          AND (
                              s.establishment_id = current_setting('app.current_establishment_id', true)::uuid
                              OR current_setting('app.bypass_rls', true) = 'true'
                          )
                    )
                );
        SQL);
        DB::statement('GRANT SELECT, INSERT, UPDATE, DELETE ON subscription_invoices TO app_user');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_invoices');
        DB::statement('ALTER TABLE subscription_invoices NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE subscription_invoices DISABLE ROW LEVEL SECURITY');

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscription_quota_usages');
        DB::statement('ALTER TABLE subscription_quota_usages NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE subscription_quota_usages DISABLE ROW LEVEL SECURITY');

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON subscriptions');
        DB::statement('ALTER TABLE subscriptions NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE subscriptions DISABLE ROW LEVEL SECURITY');
    }
};
