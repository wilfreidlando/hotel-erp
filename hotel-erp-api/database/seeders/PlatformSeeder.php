<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Platform (SaaS super-admin) seeder.
 *
 *   1. Platform admin user — admin@hotel-erp.local / admin
 *      (`is_platform_admin = true`).
 *   2. Three commercial plans — Starter / Professional / Enterprise.
 *   3. A second tenant group with one establishment + an active
 *      subscription — gives the platform dashboard non-zero KPIs out
 *      of the box.
 *
 * Idempotent: every entry uses `firstOrCreate` / `updateOrCreate`.
 * MUST run with `app.bypass_rls = true` (set by DatabaseSeeder).
 */
class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        // HOTFIX Sprint A2 — bypass RLS for the whole PlatformSeeder run.
        // `groups` table is keyed on current_group_id (no establishment),
        // so the standard `tenancy.disabled` toggle is not enough.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
        }
        try {
            $this->seedAdmin();
            $this->seedPlans();
            $this->seedSecondTenant();
        } finally {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("RESET app.bypass_rls");
            }
        }
    }

    private function seedAdmin(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@hotel-erp.local'],
            [
                'name' => 'Platform Admin',
                // Sprint 6B-1.3: the frontend login form validates
                // minLength=8, so the seed password must be at least
                // 8 chars (the old "admin" was only 4). All seed
                // accounts share the same demo password for easy
                // testing.
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => true,
                'vendor_role' => 'super_admin',
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        // Demo vendor staff — one per role, for testing the /platform
        // role-based gating. Password is the role name for clarity.
        // Écart trouvé le 9 août 2026 (session parcours-portails) : les
        // slugs ci-dessous ne correspondaient à aucun cas de
        // App\Domain\Identity\Enums\VendorRole (catalogue fermé D-011)
        // — le seeder plantait sur le premier `firstOrCreate` avec un
        // ValueError. Corrigé pour référencer le catalogue réel.
        $demoStaff = [
            ['email' => 'sales@hotel-erp.local', 'name' => 'Camille Ventes', 'vendor_role' => \App\Domain\Identity\Enums\VendorRole::COMMERCIAL_EDITOR->value, 'password' => 'Demo1234!'],
            ['email' => 'support@hotel-erp.local', 'name' => 'Léo Support', 'vendor_role' => \App\Domain\Identity\Enums\VendorRole::SUPPORT_PLATFORM->value, 'password' => 'Demo1234!'],
            ['email' => 'finance@hotel-erp.local', 'name' => 'Ana Finance', 'vendor_role' => \App\Domain\Identity\Enums\VendorRole::FINANCE_EDITOR->value, 'password' => 'Demo1234!'],
            ['email' => 'engineering@hotel-erp.local', 'name' => 'Noa Ingénierie', 'vendor_role' => \App\Domain\Identity\Enums\VendorRole::ENGINEERING_PLATFORM->value, 'password' => 'Demo1234!'],
        ];
        foreach ($demoStaff as $member) {
            User::firstOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'password' => Hash::make($member['password']),
                    'is_platform_admin' => true,
                    'vendor_role' => $member['vendor_role'],
                    'email_verified_at' => now(),
                    'locale' => 'fr',
                ],
            );
        }
    }

    private function seedPlans(): void
    {
        $plans = [
            [
                'code' => 'starter',
                'name' => 'Starter',
                'description' => "Plan d'entree pour les petits etablissements (1 hotel, 1 equipe).",
                'status' => Plan::STATUS_ACTIVE,
                'billing_period' => Plan::PERIOD_MONTHLY,
                // Devise du marché cible (D-027, Cameroun) : XAF n'a pas
                // de sous-unité, montants en unités entières. Valeurs
                // illustratives de démonstration, pas un tarif arrêté
                // (aucun taux commercial n'est consigné dans docs/).
                'price' => 65_000,
                'currency' => 'XAF',
                'included_notifications_per_period' => 1000,
                'included_storage_bytes' => 5 * 1024 * 1024 * 1024,
                'included_users' => 5,
                'included_establishments' => 1,
                'overage_policy' => Plan::OVERAGE_BLOCK,
                'overage_unit_price' => 5,
                // D-048 — un plan ne segmente plus l'accès aux modules
                // métier (tous disponibles à tout établissement) : les
                // seules features restantes sont des niveaux de service.
                'features' => [],
                'trial_days' => 14,
            ],
            [
                'code' => 'professional',
                'name' => 'Professional',
                'description' => 'Pour les etablissements de taille moyenne (jusqua 5 hotels, 25 utilisateurs).',
                'status' => Plan::STATUS_ACTIVE,
                'billing_period' => Plan::PERIOD_MONTHLY,
                'price' => 225_000,
                'currency' => 'XAF',
                'included_notifications_per_period' => 10000,
                'included_storage_bytes' => 50 * 1024 * 1024 * 1024,
                'included_users' => 25,
                'included_establishments' => 5,
                'overage_policy' => Plan::OVERAGE_CHARGE,
                'overage_unit_price' => 10,
                'features' => [
                    'sso' => true,
                ],
                'trial_days' => 21,
            ],
            [
                'code' => 'enterprise',
                'name' => 'Enterprise',
                'description' => 'Pour les chaines hotelieres (multi-etablissements, BI avancee, SLA).',
                'status' => Plan::STATUS_ACTIVE,
                'billing_period' => Plan::PERIOD_YEARLY,
                'price' => 3_200_000,
                'currency' => 'XAF',
                'included_notifications_per_period' => 100000,
                'included_storage_bytes' => 1024 * 1024 * 1024 * 1024,
                'included_users' => 200,
                'included_establishments' => 50,
                'overage_policy' => Plan::OVERAGE_CHARGE,
                'overage_unit_price' => 5,
                'features' => [
                    'sso' => true,
                    'sla_24_7' => true,
                    'dedicated_support' => true,
                    'audit_export' => true,
                ],
                'trial_days' => 30,
            ],
        ];

        foreach ($plans as $data) {
            Plan::updateOrCreate(
                ['code' => $data['code']],
                $data,
            );
        }
    }

    /**
     * Adds a second tenant group (Golden Coast Hotels) with one
     * establishment + an active subscription. Gives the platform
     * dashboard non-zero KPIs out-of-the-box.
     */
    private function seedSecondTenant(): void
    {
        $group = Group::firstOrCreate(
            ['name' => 'Golden Coast Hotels'],
            [
                'legal_name' => 'Golden Coast Hotels SA',
                'tax_id' => 'FR99999999999',
                'country_code' => 'FR',
                'settings' => null,
            ],
        );

        $est = Establishment::firstOrCreate(
            ['name' => 'Hôtel Golden Bay', 'group_id' => $group->id],
            [
                'country_code' => 'FR',
                'timezone' => 'Europe/Paris',
                'currency' => 'EUR',
                'star_rating' => 5,
                'category' => 'RESORT',
                'status' => 'active',
            ],
        );

        $planPro = Plan::where('code', 'professional')->first();
        if ($planPro === null) {
            return;
        }

        // withoutGroupScope() : sans contexte de groupe courant (cas
        // normal en seeder/CLI), le scope global BelongsToGroup ferait
        // toujours échouer la recherche du "first" et retenter un
        // insert à chaque exécution — violant l'unicité group_id dès
        // le second `db:seed` (trouvé le 18 août 2026).
        Subscription::withoutGroupScope()->firstOrCreate(
            ['group_id' => $group->id],
            [
                'id' => (string) Str::uuid(),
                'plan_id' => $planPro->id,
                'status' => 'active',
                'trial_ends_at' => null,
                'current_period_starts_at' => Carbon::now()->subDays(5),
                'current_period_ends_at' => Carbon::now()->addDays(25),
                'metadata' => null,
            ],
        );
    }
}
