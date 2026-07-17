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
            DB::transaction(function (): void {
                DB::statement("SET LOCAL app.bypass_rls = 'true'");
                $this->seedAdmin();
                $this->seedDemo();
            });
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
        $this->call(DemoDataSeeder::class);
    }
}
