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
 *   1. A platform admin (admin@hotel-erp.local / admin)
 *   2. A demo data set: group, establishment, departments, terminal,
 *      room categories, physical rooms, rate plan, daily rates.
 *
 * Production seeders should NOT use this — it inserts demo data.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Bypass RLS for the seeding session — the test fixtures
        // insert across multiple tenant-scoped tables before any
        // TenancyContext is set. SET LOCAL only lives inside a
        // transaction, so we wrap both seeders in one.
        if (DB::getDriverName() === 'pgsql') {
            // The artisan command's outer migration is itself
            // wrapped in a transaction. `SET LOCAL` only applies to
            // the current transaction, so a nested DB::transaction()
            // would create a savepoint that the outer migration
            // rolls back when it commits (and the savepoint is
            // released, losing our data).
            //
            // The fix: open ONE transaction here, set the bypass
            // on it, and let the migration's outer transaction
            // commit naturally. The data is committed by the
            // migration transaction.
            //
            // Actually, the SIMPLEST and most robust fix is to
            // SET the bypass without LOCAL (session-level) before
            // any inserts. SET applies to the whole connection,
            // and since each artisan command uses a single
            // connection, this works without savepoint issues.
            DB::statement("SET app.bypass_rls = 'true'");
            try {
                $this->seedAdmin();
                $this->seedDemo();
            } finally {
                DB::statement("RESET app.bypass_rls");
            }
            return;
        }

        $this->seedAdmin();
        $this->seedDemo();
    }

    private function seedAdmin(): void
    {
        // Platform admin seeding lives in PlatformSeeder (it also
        // creates the commercial plans + a second tenant so the
        // platform dashboard has non-zero KPIs from the first run).
        $this->call(PlatformSeeder::class);
    }

    private function seedDemo(): void
    {
        // Identity catalogue + the demo owner user (Module 4).
        // MUST run BEFORE DemoDataSeeder so the owner can be linked
        // to the establishment the demo seeder creates.
        $this->call(IdentitySeeder::class);
        $this->call(DemoDataSeeder::class);
        // ADR-0027 §3 — every establishment MUST have KITCHEN + BAR + TECHNIQUE + ECONOMAT warehouses.
        $this->call(DefaultWarehouseSeeder::class);
        // Sample stock catalog + supplier directory.
        $this->call(InventoryPurchasingDemoSeeder::class);
    }
}
