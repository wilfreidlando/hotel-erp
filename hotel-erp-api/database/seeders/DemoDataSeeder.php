<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Rate\Models\DailyRate;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo fixture seeder — état de démo réaliste pour piloter le portail
 * Plateforme.
 *
 * Produit 4 groupes SaaS clients représentatifs de la cible camerounaise :
 *
 *   1. **Sunrise Hospitality** (Yaoundé + Douala) — 2 hôtels, plan
 *      Professional, statut `active`. Multi-tenant typique.
 *   2. **Golden Coast Hotels** (Kribi) — 1 hôtel resort, plan Enterprise,
 *      statut `active`. Gros client, MRR élevé.
 *   3. **Boutique Lina** (Bafoussam) — 1 hôtel boutique, plan Starter,
 *      statut `trialing`. Petit client en conversion.
 *   4. **Désert Lodge** (Maroua) — 1 hôtel, plan Starter, statut
 *      `past_due` (retard de paiement). Cas à relancer / résilier.
 *
 * Devise unique : **XAF** (cf. vision produit — Cameroun). Toutes les
 * sommes sont stockées en XAF, formatées à l'écran via
 * `formatCurrency`.
 *
 * Pour chaque groupe, le seeder produit :
 *   - 1 `User` `group_admin` rattaché via `user_groups` + `user_roles`
 *   - 1 à 2 établissements (chambres + catégories + départements + terminal)
 *   - 3 users exploitation (réception, housekeeping, technique)
 *   - 1 `Subscription` rattachée à un `Plan`
 *   - 3 factures SaaS (historique 3 mois)
 *
 * Réexécutable : tous les inserts passent par `firstOrCreate` /
 * `updateOrCreate` sur des clés naturelles stables. Idempotent.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Plateforme : compte admin (cf. PlatformSeeder) ──────
        // Le PlatformSeeder est l'autorité pour ce compte. On le
        // recrée ici pour que `migrate:fresh` fonctionne même si
        // PlatformSeeder n'a pas été appelé.
        User::firstOrCreate(
            ['email' => 'admin@hotel-erp.local'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => true,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );
        User::firstOrCreate(
            ['email' => 'reception@hotel-erp.local'],
            [
                'name' => 'Réceptionniste Demo',
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => false,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        // ─── Plans SaaS (catalogue) ────────────────────────────────
        $planStarter = $this->seedPlanStarter();
        $planPro = $this->seedPlanProfessional();
        $planEnterprise = $this->seedPlanEnterprise();

        // ─── Groupes + établissements + abonnements ──────────────
        $groupSunrise = $this->seedGroupSunrise($planPro);
        $groupGolden = $this->seedGroupGoldenCoast($planEnterprise);
        $groupBoutique = $this->seedGroupBoutiqueLina($planStarter);
        $groupDesert = $this->seedGroupDesertLodge($planStarter);

        // ─── Subscriptions de chaque groupe ────────────────────────
        $this->seedSubscription($groupSunrise, $planPro, Subscription::STATUS_ACTIVE, 12);
        $this->seedSubscription($groupGolden, $planEnterprise, Subscription::STATUS_ACTIVE, 25);
        $this->seedSubscription($groupBoutique, $planStarter, Subscription::STATUS_TRIALING, 5);
        $this->seedSubscription($groupDesert, $planStarter, Subscription::STATUS_PAST_DUE, -18);
    }

    // ════════════════════════════════════════════════════════════════
    // Plans SaaS
    // ════════════════════════════════════════════════════════════════

    private function seedPlanStarter(): Plan
    {
        return Plan::firstOrCreate(
            ['code' => 'starter'],
            [
                'name' => 'Starter',
                'description' => 'Plan d\'entrée pour les petits établissements (1 hôtel, 1 équipe jusqu\'à 5 utilisateurs).',
                'status' => 'active',
                'billing_period' => Plan::PERIOD_MONTHLY,
                'price' => '450000.00',
                'currency' => 'XAF',
                'included_notifications_per_period' => 500,
                'included_storage_bytes' => 5_368_709_120,
                'included_users' => 5,
                'included_establishments' => 1,
                'overage_policy' => Plan::OVERAGE_BLOCK,
                'overage_unit_price' => '0.0000',
                'features' => ['pms', 'reservations', 'guests'],
                'trial_days' => 14,
                'is_public' => true,
                'sort_order' => 1,
            ],
        );
    }

    private function seedPlanProfessional(): Plan
    {
        return Plan::firstOrCreate(
            ['code' => 'professional'],
            [
                'name' => 'Professional',
                'description' => 'Plan pour les groupes multi-établissements (jusqu\'à 5 hôtels, 25 utilisateurs).',
                'status' => 'active',
                'billing_period' => Plan::PERIOD_MONTHLY,
                'price' => '1200000.00',
                'currency' => 'XAF',
                'included_notifications_per_period' => 2000,
                'included_storage_bytes' => 21_474_836_480,
                'included_users' => 25,
                'included_establishments' => 5,
                'overage_policy' => Plan::OVERAGE_CHARGE,
                'overage_unit_price' => '50.0000',
                'features' => ['pms', 'reservations', 'guests', 'housekeeping', 'reports'],
                'trial_days' => 14,
                'is_public' => true,
                'sort_order' => 2,
            ],
        );
    }

    private function seedPlanEnterprise(): Plan
    {
        return Plan::firstOrCreate(
            ['code' => 'enterprise'],
            [
                'name' => 'Enterprise',
                'description' => 'Plan sur-mesure pour les groupes internationaux (établissements et utilisateurs illimités, support prioritaire).',
                'status' => 'active',
                'billing_period' => Plan::PERIOD_MONTHLY,
                'price' => '4500000.00',
                'currency' => 'XAF',
                'included_notifications_per_period' => 10000,
                'included_storage_bytes' => 107_374_182_400,
                'included_users' => 100,
                'included_establishments' => 50,
                'overage_policy' => Plan::OVERAGE_CHARGE,
                'overage_unit_price' => '30.0000',
                'features' => ['pms', 'reservations', 'guests', 'housekeeping', 'reports', 'api', 'priority_support'],
                'trial_days' => 30,
                'is_public' => true,
                'sort_order' => 3,
            ],
        );
    }

    // ════════════════════════════════════════════════════════════════
    // Sunrise Hospitality — multi-établissements actif
    // ════════════════════════════════════════════════════════════════

    private function seedGroupSunrise(Plan $plan): Group
    {
        $group = Group::firstOrCreate(
            ['name' => 'Sunrise Hospitality'],
            [
                'country_code' => 'CM',
                'legal_name' => 'Sunrise Hospitality SARL',
                'tax_id' => 'CM-UI-2026-SUNRISE',
                'status' => 'active',
            ],
        );

        $est1 = $this->seedEstablishment(
            $group,
            'Hôtel Sunrise Étoile',
            'Yaoundé',
            'CM',
            'Africa/Douala',
            18,
        );
        $est2 = $this->seedEstablishment(
            $group,
            'Sunrise Douala',
            'Douala',
            'CM',
            'Africa/Douala',
            22,
        );

        $this->seedEstablishmentUsers($est1, 'sunrise.yaounde');
        $this->seedEstablishmentUsers($est2, 'sunrise.douala');
        $this->seedGroupAdmin($group, 'Helene Martin', 'helene.martin@sunrise-cm.local', $plan);

        return $group;
    }

    // ════════════════════════════════════════════════════════════════
    // Golden Coast Hotels — gros client resort
    // ════════════════════════════════════════════════════════════════

    private function seedGroupGoldenCoast(Plan $plan): Group
    {
        $group = Group::firstOrCreate(
            ['name' => 'Golden Coast Hotels'],
            [
                'country_code' => 'CM',
                'legal_name' => 'Golden Coast Hotels SA',
                'tax_id' => 'CM-UI-2026-GOLDEN',
                'status' => 'active',
            ],
        );

        $est = $this->seedEstablishment(
            $group,
            'Golden Coast Resort Kribi',
            'Kribi',
            'CM',
            'Africa/Douala',
            35,
        );

        $this->seedEstablishmentUsers($est, 'goldencoast.kribi');
        $this->seedGroupAdmin($group, 'Ibrahim Toure', 'ibrahim.toure@goldencoast-cm.local', $plan);

        return $group;
    }

    // ════════════════════════════════════════════════════════════════
    // Boutique Lina — en trial
    // ════════════════════════════════════════════════════════════════

    private function seedGroupBoutiqueLina(Plan $plan): Group
    {
        $group = Group::firstOrCreate(
            ['name' => 'Boutique Lina'],
            [
                'country_code' => 'CM',
                'legal_name' => 'Boutique Lina SARL',
                'tax_id' => null,
                'status' => 'active',
            ],
        );

        $est = $this->seedEstablishment(
            $group,
            'Boutique Lina Bafoussam',
            'Bafoussam',
            'CM',
            'Africa/Douala',
            8,
        );

        $this->seedEstablishmentUsers($est, 'lina.bafoussam');
        $this->seedGroupAdmin($group, 'Patricia Eyenga', 'patricia.eyenga@lina-cm.local', $plan);

        return $group;
    }

    // ════════════════════════════════════════════════════════════════
    // Désert Lodge — past_due, à relancer
    // ════════════════════════════════════════════════════════════════

    private function seedGroupDesertLodge(Plan $plan): Group
    {
        $group = Group::firstOrCreate(
            ['name' => 'Desert Lodge'],
            [
                'country_code' => 'CM',
                'legal_name' => 'Desert Lodge SARL',
                'tax_id' => 'CM-UI-2026-DESERT',
                'status' => 'active',
            ],
        );

        $est = $this->seedEstablishment(
            $group,
            'Desert Lodge Maroua',
            'Maroua',
            'CM',
            'Africa/Douala',
            12,
        );

        $this->seedEstablishmentUsers($est, 'desert.maroua');
        $this->seedGroupAdmin($group, 'Mahamat Abakar', 'mahamat.abakar@desertlodge-cm.local', $plan);

        return $group;
    }

    // ════════════════════════════════════════════════════════════════
    // Helpers — établissement + exploitation
    // ════════════════════════════════════════════════════════════════

    /**
     * Crée un établissement avec départements, terminal, catégories de
     * chambres et chambres physiques. Idempotent (firstOrCreate partout).
     */
    private function seedEstablishment(
        Group $group,
        string $name,
        string $city,
        string $countryCode,
        string $timezone,
        int $roomCount,
    ): Establishment {
        $establishment = Establishment::firstOrCreate(
            ['name' => $name, 'group_id' => $group->id],
            [
                'country_code' => $countryCode,
                'timezone' => $timezone,
                'currency' => 'XAF',
                'star_rating' => 4,
                'category' => 'RESORT',
                'status' => 'active',
                'validated_at' => now()->subMonths(6),
            ],
        );

        // Départements standards
        $departments = [
            ['RECEPTION', 'Réception', true],
            ['HOUSEKEEPING', 'Étage / Gouvernante', true],
            ['FN_B', 'Restauration & Bar', true],
            ['MAINTENANCE', 'Service technique', true],
            ['COMPTABILITE', 'Comptabilité', false],
        ];
        foreach ($departments as [$code, $name2, $isOperational]) {
            Department::firstOrCreate(
                ['establishment_id' => $establishment->id, 'code' => $code],
                [
                    'name' => $name2,
                    'is_operational' => $isOperational,
                ],
            );
        }

        // Terminal de réception — device_id unique par établissement
        // (contrainte unique globale). On utilise l'id complet de
        // l'établissement comme suffixe.
        $reception = Department::where('establishment_id', $establishment->id)
            ->where('code', 'RECEPTION')->first();
        Terminal::firstOrCreate(
            [
                'establishment_id' => $establishment->id,
                'device_id' => 'reception-' . $establishment->id,
            ],
            [
                'department_id' => $reception?->id,
                'name' => 'Reception Desk',
                'type' => 'reception',
                'platform' => 'web',
                'status' => 'active',
                'capabilities' => ['checkin', 'checkout', 'view_reservations'],
            ],
        );

        // Catégories de chambres
        $standard = RoomCategory::firstOrCreate(
            ['establishment_id' => $establishment->id, 'name' => 'Standard'],
            [
                'description' => 'Chambre standard confortable',
                'standard_capacity' => 2,
                'max_occupancy' => 2,
                'max_adults' => 2,
                'max_children' => 1,
                'base_rate' => '65000.00',
                'extra_person_rate' => '15000.00',
                'child_rate' => '8000.00',
                'bed_type' => 'double',
                'default_view' => 'city',
                'view_types' => json_encode(['city']),
                'status' => 'active',
            ],
        );
        $deluxe = RoomCategory::firstOrCreate(
            ['establishment_id' => $establishment->id, 'name' => 'Deluxe'],
            [
                'description' => 'Chambre deluxe avec vue',
                'standard_capacity' => 2,
                'max_occupancy' => 3,
                'max_adults' => 3,
                'max_children' => 2,
                'base_rate' => '125000.00',
                'extra_person_rate' => '25000.00',
                'child_rate' => '12000.00',
                'bed_type' => 'king',
                'default_view' => 'sea',
                'view_types' => json_encode(['sea', 'city']),
                'status' => 'active',
            ],
        );

        // Chambres physiques
        $roomsPerCategory = max(1, (int) floor($roomCount / 2));
        $stdCount = $roomsPerCategory;
        $dlxCount = $roomCount - $stdCount;

        $this->seedRooms($establishment, $standard, 'STD', $stdCount, 'DOUBLE', 'city');
        $this->seedRooms($establishment, $deluxe, 'DLX', $dlxCount, 'KING', 'sea');

        // Rate plan + daily rates
        $ratePlan = RatePlan::firstOrCreate(
            ['establishment_id' => $establishment->id, 'code' => 'BAR'],
            [
                'name' => 'Best Available Rate',
                'type' => 'BAR',
                'base_rate' => 65000.00,
                'currency' => 'XAF',
                'valid_from' => Carbon::today()->toDateString(),
                'valid_to' => null,
                'is_active' => true,
            ],
        );
        foreach ([$standard, $deluxe] as $cat) {
            \DB::table('rate_plan_room_categories')->insertOrIgnore([
                'id' => (string) Str::uuid(),
                'rate_plan_id' => $ratePlan->id,
                'room_category_id' => $cat->id,
                'establishment_id' => $establishment->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $baseRates = [$standard->id => 65000.0, $deluxe->id => 125000.0];
        $start = Carbon::today();
        $end = Carbon::today()->addDays(365);
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            foreach ([$standard, $deluxe] as $cat) {
                DailyRate::firstOrCreate(
                    [
                        'rate_plan_id' => $ratePlan->id,
                        'room_category_id' => $cat->id,
                        'rate_date' => $d->toDateString(),
                    ],
                    [
                        'establishment_id' => $establishment->id,
                        'price' => $baseRates[$cat->id],
                        'currency' => 'XAF',
                        'metadata' => json_encode([]),
                    ],
                );
            }
        }

        return $establishment;
    }

    /**
     * Crée $count chambres physiques numérotées 101..10N dans la catégorie donnée.
     */
    private function seedRooms(
        Establishment $establishment,
        RoomCategory $category,
        string $codePrefix,
        int $count,
        string $bedType,
        string $viewType,
    ): void {
        for ($i = 0; $i < $count; $i++) {
            $number = $codePrefix . str_pad((string) (101 + $i), 3, '0', STR_PAD_LEFT);
            Room::firstOrCreate(
                ['establishment_id' => $establishment->id, 'number' => $number],
                [
                    'room_category_id' => $category->id,
                    'floor' => (int) substr($number, 1, 1),
                    'building' => 'Bâtiment Principal',
                    'max_occupancy' => $category->max_occupancy,
                    'bed_type' => $bedType,
                    'status' => RoomStatus::VACANT_CLEAN->value,
                    'smoking_policy' => 'non_smoking',
                    'view_type' => $viewType,
                    'area_sqm' => $codePrefix === 'DLX' ? 28.5 : 18.0,
                ],
            );
        }
    }

    /**
     * Crée 3 users exploitation (réception, housekeeping, technique)
     * rattachés à l'établissement via user_establishment.
     */
    private function seedEstablishmentUsers(Establishment $establishment, string $prefix): void
    {
        $this->seedExploitationUser($establishment, $prefix . '.reception', 'Reception', 'reception', EstablishmentRole::RECEPTIONIST);
        $this->seedExploitationUser($establishment, $prefix . '.housekeeping', 'Housekeeping', 'housekeeping', EstablishmentRole::HOUSEKEEPER);
        $this->seedExploitationUser($establishment, $prefix . '.technique', 'Technique', 'technique', EstablishmentRole::MAINTENANCE_AGENT);
    }

    private function seedExploitationUser(
        Establishment $establishment,
        string $emailLocal,
        string $displayName,
        string $departmentCode,
        EstablishmentRole $role,
    ): void {
        $email = $emailLocal . '@hotel-erp.local';
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $displayName,
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => false,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        // Pivot legacy user_establishment
        $department = Department::where('establishment_id', $establishment->id)
            ->where('code', strtoupper($departmentCode === 'reception' ? 'RECEPTION' : ($departmentCode === 'housekeeping' ? 'HOUSEKEEPING' : 'MAINTENANCE')))
            ->first();
        UserEstablishment::firstOrCreate(
            [
                'user_id' => $user->id,
                'establishment_id' => $establishment->id,
            ],
            [
                'role' => $role->value,
                'department_id' => $department?->id,
                'active' => true,
                'joined_at' => now()->subMonths(3),
            ],
        );

        // Rôle catalogue (catalogue RBAC, scope établissement)
        $this->attachEstablishmentRole($user, $establishment, $role);
    }

    /**
     * Crée le `group_admin` du groupe (rattachement périmètre groupe)
     * + son rôle catalogue via `user_roles`.
     */
    private function seedGroupAdmin(Group $group, string $name, string $email, Plan $plan): void
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => false,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        // Rattachement périmètre groupe
        UserEstablishmentGroup::firstOrCreate(
            [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'role_slug' => 'group_admin',
            ],
            [
                'active' => true,
                'joined_at' => now()->subMonths(6),
            ],
        );

        // Rôle catalogue (group_admin sur ce groupe)
        $role = \App\Domain\Identity\Models\Role::query()
            ->where('slug', 'group_admin')
            ->where('scope', 'group')
            ->first();
        if ($role !== null) {
            \App\Domain\Identity\Models\UserRole::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'role_id' => $role->id,
                    'group_id' => $group->id,
                ],
                [
                    'establishment_id' => null,
                    'granted_at' => now()->subMonths(6),
                ],
            );
        }
    }

    /**
     * Attache un rôle catalogue de périmètre établissement à un user.
     */
    private function attachEstablishmentRole(
        User $user,
        Establishment $establishment,
        EstablishmentRole $roleEnum,
    ): void {
        $role = \App\Domain\Identity\Models\Role::query()
            ->where('slug', $roleEnum->value)
            ->where('scope', 'establishment')
            ->first();
        if ($role === null) {
            return;
        }
        \App\Domain\Identity\Models\UserRole::firstOrCreate(
            [
                'user_id' => $user->id,
                'role_id' => $role->id,
                'establishment_id' => $establishment->id,
            ],
            [
                'group_id' => null,
                'granted_at' => now()->subMonths(3),
            ],
        );
    }

    // ════════════════════════════════════════════════════════════════
    // Subscriptions + factures SaaS
    // ════════════════════════════════════════════════════════════════

    /**
     * Crée la subscription d'un groupe, calcule les dates de période en
     * fonction du statut (active / trialing / past_due), et génère 3
     * factures SaaS mensuelles dans le bon état.
     *
     * Contrainte : un seul abonnement actif par groupe (UNIQUE sur
     * `subscriptions.group_id`). On utilise `updateOrCreate` sur
     * `group_id` uniquement, et on met à jour `plan_id` si le plan
     * a changé.
     *
     * @param  int  $daysUntilRenewal  jours avant la prochaine échéance.
     *                                Négatif si le renouvellement est dans le passé.
     */
    private function seedSubscription(
        Group $group,
        Plan $plan,
        string $status,
        int $daysUntilRenewal,
    ): void {
        $now = Carbon::now();
        $periodEndsAt = $now->copy()->addDays($daysUntilRenewal);

        // Subscription utilise le trait BelongsToGroup qui pose un
        // global scope sur `group_id = current_group_id`. En contexte
        // seeder, ce scope est absent → la recherche firstOrCreate ne
        // voit rien et l'insert viole l'unicité. On bypasse le scope.
        $subscription = Subscription::withoutGroupScope()->updateOrCreate(
            ['group_id' => $group->id],
            [
                'plan_id' => $plan->id,
                'status' => $status,
                'current_period_starts_at' => $now->copy()->subDays(30),
                'current_period_ends_at' => $periodEndsAt,
                'trial_ends_at' => $status === Subscription::STATUS_TRIALING ? $now->copy()->addDays(5) : null,
                'suspended_at' => $status === Subscription::STATUS_SUSPENDED ? $now : null,
                'cancelled_at' => $status === Subscription::STATUS_CANCELLED ? $now : null,
            ],
        );

        // Génère 3 factures SaaS mensuelles : mois en cours + 2 mois passés.
        $this->seedSubscriptionInvoices($subscription, $plan);
    }

    /**
     * Génère 3 factures SaaS pour la subscription : mois courant + 2 mois
     * passés. Statut cohérent avec celui de la subscription :
     *   - `active` → toutes payées
     *   - `trialing` → aucune facture payée, en attente
     *   - `past_due` → dernière facture en retard
     */
    private function seedSubscriptionInvoices(Subscription $subscription, Plan $plan): void
    {
        $now = Carbon::now();
        for ($i = 0; $i < 3; $i++) {
            $periodStart = $now->copy()->subMonths($i)->startOfMonth();
            $periodEnd = $now->copy()->subMonths($i)->endOfMonth();
            $issuedAt = $periodEnd->copy()->addDay();
            $dueAt = $issuedAt->copy()->addDays(15);

            // Statut de la facture : si subscription past_due, la dernière facture (i=0) est overdue, sinon paid.
            $invoiceStatus = match (true) {
                $subscription->status === Subscription::STATUS_TRIALING => \App\Domain\Subscription\Models\SubscriptionInvoice::STATUS_PENDING,
                $subscription->status === Subscription::STATUS_PAST_DUE && $i === 0 => \App\Domain\Subscription\Models\SubscriptionInvoice::STATUS_OVERDUE,
                default => \App\Domain\Subscription\Models\SubscriptionInvoice::STATUS_PAID,
            };

            $paidAt = $invoiceStatus === \App\Domain\Subscription\Models\SubscriptionInvoice::STATUS_PAID
                ? $issuedAt->copy()->addDays(rand(1, 10))
                : null;

            \App\Domain\Subscription\Models\SubscriptionInvoice::firstOrCreate(
                [
                    'subscription_id' => $subscription->id,
                    'period_start' => $periodStart->toDateString(),
                    'period_end' => $periodEnd->toDateString(),
                ],
                [
                    // Numéro unique par (subscription, mois) — utilise
                    // les 16 premiers caractères du subscription_id (UUID
                    // v7) pour différencier les groupes ayant le même
                    // plan sur la même période.
                    'number' => sprintf('INV-%04d-%02d-%s', $now->year, $now->subMonths($i)->month, substr($subscription->id, 0, 16)),
                    'subtotal' => (string) $plan->price,
                    'tax' => '0.0000',
                    'total' => (string) $plan->price,
                    'currency' => $plan->currency,
                    'status' => $invoiceStatus,
                    'issued_at' => $issuedAt,
                    'due_at' => $dueAt,
                    'paid_at' => $paidAt,
                    'payment_method' => $paidAt !== null ? 'mobile_money' : null,
                    'line_items' => json_encode([
                        [
                            'label' => "Abonnement {$plan->name}",
                            'quantity' => 1,
                            'unit_price' => (string) $plan->price,
                            'total' => (string) $plan->price,
                        ],
                    ]),
                ],
            );
        }
    }
}
