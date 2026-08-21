<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Root dev-only seeder. Seeds the minimum data needed to make the
 * stack work end-to-end:
 *
 *   1. A platform admin (admin@hotel-erp.local / Demo1234!)
 *   2. A demo data set: group, establishment, departments, terminal,
 *      room categories, physical rooms, rate plan, daily rates,
 *      chart of accounts, etc.
 *
 * Production seeders should NOT use this — it inserts demo data.
 *
 * ## RLS
 *
 * Depuis août 2026, la RLS est désactivée sur toutes les tables
 * `public.*` (cf. migration `2026_08_23_000001_disable_rls_all_tables`).
 * L'isolation multi-tenant est portée par les middlewares applicatifs
 * (`EnsurePlatformAdmin`, `EnsureGroupContext`,
 * `ScopeToCurrentEstablishment`, `PermissionChecker`). Réintroduire
 * un mécanisme RLS fonctionnel reste un chantier à part.
 *
 * Ce seeder reste donc simple : aucun wrapper RLS nécessaire.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin();
        $this->seedDemo();
    }

    private function seedAdmin(): void
    {
        $this->call(PlatformSeeder::class);
    }

    private function seedDemo(): void
    {
        // ADR-0032 — catalogue RBAC (permissions + rôles plateforme/
        // groupe/établissement). MUST run before IdentitySeeder, qui
        // rattache le compte de démo aux rôles de ce catalogue.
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
        // Plateforme SaaS — tickets support, établissements en attente
        // de validation, etc. (cf. DemoPlatformDataSeeder).
        $this->call(DemoPlatformDataSeeder::class);
    }
}
