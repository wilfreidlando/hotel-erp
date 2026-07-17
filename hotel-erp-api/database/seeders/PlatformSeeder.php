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
        $this->seedAdmin();
        $this->seedPlans();
        $this->seedSecondTenant();
    }

    private function seedAdmin(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@hotel-erp.local'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('admin'),
                'is_platform_admin' => true,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );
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
                'price' => 99.00,
                'currency' => 'EUR',
                'included_notifications_per_period' => 1000,
                'included_storage_bytes' => 5 * 1024 * 1024 * 1024,
                'included_users' => 5,
                'included_establishments' => 1,
                'overage_policy' => Plan::OVERAGE_BLOCK,
                'overage_unit_price' => 0.0200,
                'features' => [
                    'housekeeping' => true,
                    'maintenance' => true,
                    'reservations' => true,
                ],
                'trial_days' => 14,
            ],
            [
                'code' => 'professional',
                'name' => 'Professional',
                'description' => 'Pour les etablissements de taille moyenne (jusqua 5 hotels, 25 utilisateurs).',
                'status' => Plan::STATUS_ACTIVE,
                'billing_period' => Plan::PERIOD_MONTHLY,
                'price' => 349.00,
                'currency' => 'EUR',
                'included_notifications_per_period' => 10000,
                'included_storage_bytes' => 50 * 1024 * 1024 * 1024,
                'included_users' => 25,
                'included_establishments' => 5,
                'overage_policy' => Plan::OVERAGE_CHARGE,
                'overage_unit_price' => 0.0150,
                'features' => [
                    'housekeeping' => true,
                    'maintenance' => true,
                    'reservations' => true,
                    'channel_manager' => true,
                    'revenue_management' => true,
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
                'price' => 4990.00,
                'currency' => 'EUR',
                'included_notifications_per_period' => 100000,
                'included_storage_bytes' => 1024 * 1024 * 1024 * 1024,
                'included_users' => 200,
                'included_establishments' => 50,
                'overage_policy' => Plan::OVERAGE_CHARGE,
                'overage_unit_price' => 0.0080,
                'features' => [
                    'housekeeping' => true,
                    'maintenance' => true,
                    'reservations' => true,
                    'channel_manager' => true,
                    'revenue_management' => true,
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

        Subscription::firstOrCreate(
            ['establishment_id' => $est->id],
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
