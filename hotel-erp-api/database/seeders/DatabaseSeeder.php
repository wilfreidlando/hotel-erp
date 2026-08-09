<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\PlatformSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Root dev-only seeder. Seeds the minimum data needed to make the
 * stack work end-to-end:
 *
 *   1. A platform admin (admin@hotel-erp.local / Demo1234!)
 *   2. A demo data set: group, establishment, departments, terminal,
 *      room categories, physical rooms, rate plan, daily rates.
 *
 * Production seeders should NOT use this — it inserts demo data.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // HOTFIX Sprint A2 — re-assert the RLS bypass before EACH
        // child seeder. The `groups` table is keyed on
        // `app.current_group_id` (not `establishment_id`), so the
        // tenant bypass doesn't cover it. Easiest fix: blanket
        // bypass for the duration of every seeder call.
        $this->seedAdmin();
        $this->seedDemo();
    }

    private function seedAdmin(): void
    {
        $this->withBypass(function (): void {
            $this->call(PlatformSeeder::class);
        });
    }

    private function seedDemo(): void
    {
        $this->withBypass(function (): void {
            // ADR-0032 — catalogue RBAC (permissions + rôles plateforme/
            // groupe/établissement). MUST run before IdentitySeeder,
            // qui rattache le compte de démo aux rôles de ce catalogue.
            $this->call(RoleAndPermissionCatalogSeeder::class);
            // Identity catalogue + the demo owner user (Module 4).
            // MUST run BEFORE DemoDataSeeder so the owner can be linked
            // to the establishment the demo seeder creates.
            $this->call(IdentitySeeder::class);
            $this->call(DemoDataSeeder::class);
            // ADR-0027 §3 — every establishment MUST have KITCHEN + BAR + TECHNIQUE + ECONOMAT warehouses.
            $this->call(DefaultWarehouseSeeder::class);
            // Sample stock catalog + supplier directory.
            $this->call(InventoryPurchasingDemoSeeder::class);
            // Sprint C4 — M32 (Comptabilité): PCG + journals.
            $this->call(ChartOfAccountsSeeder::class);
            $this->call(AccountingJournalSeeder::class);
        });
    }

    /**
     * Wrap the given closure in `SET app.bypass_rls = 'true'` /
     * `RESET` so it sees no RLS restrictions. Idempotent across
     * nested calls (re-asserts the bypass if the parent already
     * set it).
     */
    private function withBypass(\Closure $fn): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $fn();
            return;
        }
        DB::statement("SET app.bypass_rls = 'true'");
        try {
            $fn();
        } finally {
            DB::statement("RESET app.bypass_rls");
        }
    }
}