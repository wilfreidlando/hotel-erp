<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Identity catalogue + first owner user (Module 4).
 *
 *   1. Seeds the global role + permission catalogue (matches the
 *      constants declared on the Role and Permission models).
 *   2. Grants each role its default permission set via
 *      `role_permissions`.
 *   3. Creates an "owner" demo account:
 *        owner@hotel-erp.local / owner
 *      bound to the Sunrise Hospitality group with two formal
 *      role grants (group_admin + establishment_admin) AND a
 *      legacy `user_establishment` pivot row. The hotel owner
 *      is the canonical user the rest of the demo journey tests.
 *
 * Idempotent: every entry uses `firstOrCreate` / `updateOrCreate`.
 * MUST run inside a transaction with `app.bypass_rls = true` (set
 * by the seeder orchestration in DatabaseSeeder).
 */
class IdentitySeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPermissions();
        $rolesBySlug = $this->seedRoles();
        $this->bindRolePermissions($rolesBySlug);
        $this->seedOwner();
    }

    /**
     * @return array<string, array{slug:string, permissions:array<int,string>}>
     */
    private function seedRoles(): array
    {
        $definitions = [
            [
                'slug' => Role::SLUG_GROUP_ADMIN,
                'name' => 'Administrateur de groupe',
                'description' => 'Pilote un groupe hôtelier (multi-établissements). Accès complet au périmètre du groupe.',
                'priority' => 100,
                'permissions' => [
                    Permission::USERS_MANAGE,
                    Permission::USERS_VIEW,
                    Permission::ROLES_MANAGE,
                    Permission::ROLES_VIEW,
                    Permission::INVITATIONS_MANAGE,
                    Permission::INVITATIONS_VIEW,
                    Permission::SESSIONS_MANAGE,
                    Permission::SESSIONS_VIEW,
                    Permission::AUDIT_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_ESTABLISHMENT_ADMIN,
                'name' => "Directeur d'établissement",
                'description' => "Pilote un établissement unique. Accès complet à son périmètre.",
                'priority' => 80,
                'permissions' => [
                    Permission::USERS_MANAGE,
                    Permission::USERS_VIEW,
                    Permission::ROLES_MANAGE,
                    Permission::ROLES_VIEW,
                    Permission::INVITATIONS_MANAGE,
                    Permission::INVITATIONS_VIEW,
                    Permission::SESSIONS_MANAGE,
                    Permission::SESSIONS_VIEW,
                    Permission::AUDIT_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_DIRECTOR,
                'name' => 'Directeur général',
                'description' => 'Vision globale de l\'établissement, validation des seuils (remises, annulations, no-show).',
                'priority' => 60,
                'permissions' => [
                    Permission::USERS_VIEW,
                    Permission::ROLES_VIEW,
                    Permission::INVITATIONS_VIEW,
                    Permission::SESSIONS_VIEW,
                    Permission::AUDIT_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_MANAGER,
                'name' => 'Manager de service',
                'description' => 'Responsable d\'un département (réception, étages, technique, etc.).',
                'priority' => 50,
                'permissions' => [
                    Permission::USERS_VIEW,
                    Permission::ROLES_VIEW,
                    Permission::INVITATIONS_VIEW,
                    Permission::SESSIONS_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_RECEPTIONIST,
                'name' => 'Réceptionniste',
                'description' => 'Front desk — check-in / check-out / folio client.',
                'priority' => 30,
                'permissions' => [
                    Permission::USERS_VIEW,
                    Permission::SESSIONS_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_HOUSEKEEPER,
                'name' => 'Gouvernante / Étages',
                'description' => 'Personnel d\'étage — gestion du planning de nettoyage.',
                'priority' => 25,
                'permissions' => [
                    Permission::USERS_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_MAINTENANCE,
                'name' => 'Service technique',
                'description' => 'Maintenance — tickets techniques et signalements.',
                'priority' => 25,
                'permissions' => [
                    Permission::USERS_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_ACCOUNTANT,
                'name' => 'Comptabilité',
                'description' => 'Back-office comptable — facturation, paiements, remises en banque.',
                'priority' => 40,
                'permissions' => [
                    Permission::USERS_VIEW,
                    Permission::AUDIT_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_RATE_MANAGER,
                'name' => 'Revenue Manager',
                'description' => 'Yield management — plans tarifaires, restrictions, surcharges.',
                'priority' => 45,
                'permissions' => [
                    Permission::USERS_VIEW,
                    Permission::AUDIT_VIEW,
                ],
            ],
            [
                'slug' => Role::SLUG_NIGHT_AUDITOR,
                'name' => 'Auditeur de nuit',
                'description' => 'Night audit — clôture journalière, contrôle cohérence folios.',
                'priority' => 35,
                'permissions' => [
                    Permission::USERS_VIEW,
                    Permission::SESSIONS_VIEW,
                    Permission::AUDIT_VIEW,
                ],
            ],
        ];

        $bySlug = [];
        foreach ($definitions as $def) {
            $role = Role::updateOrCreate(
                ['slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'is_system' => true,
                    'priority' => $def['priority'],
                    'metadata' => null,
                ],
            );
            $bySlug[$def['slug']] = $role;
        }
        return $bySlug;
    }

    private function seedPermissions(): void
    {
        $permissions = [
            [Permission::USERS_MANAGE, 'Gérer les utilisateurs', 'Identité'],
            [Permission::USERS_VIEW, 'Voir les utilisateurs', 'Identité'],
            [Permission::ROLES_MANAGE, 'Gérer les rôles', 'Identité'],
            [Permission::ROLES_VIEW, 'Voir les rôles', 'Identité'],
            [Permission::INVITATIONS_MANAGE, 'Gérer les invitations', 'Identité'],
            [Permission::INVITATIONS_VIEW, 'Voir les invitations', 'Identité'],
            [Permission::SESSIONS_MANAGE, 'Gérer les sessions', 'Identité'],
            [Permission::SESSIONS_VIEW, 'Voir les sessions', 'Identité'],
            [Permission::AUDIT_VIEW, 'Voir le journal d\'audit', 'Audit'],
        ];
        foreach ($permissions as [$slug, $name, $group]) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'group' => $group,
                    'description' => null,
                    'is_system' => true,
                ],
            );
        }
    }

    /**
     * @param array<string, Role> $rolesBySlug
     */
    private function bindRolePermissions(array $rolesBySlug): void
    {
        $definitions = [
            Role::SLUG_GROUP_ADMIN => [
                Permission::USERS_MANAGE,
                Permission::USERS_VIEW,
                Permission::ROLES_MANAGE,
                Permission::ROLES_VIEW,
                Permission::INVITATIONS_MANAGE,
                Permission::INVITATIONS_VIEW,
                Permission::SESSIONS_MANAGE,
                Permission::SESSIONS_VIEW,
                Permission::AUDIT_VIEW,
            ],
            Role::SLUG_ESTABLISHMENT_ADMIN => [
                Permission::USERS_MANAGE,
                Permission::USERS_VIEW,
                Permission::ROLES_MANAGE,
                Permission::ROLES_VIEW,
                Permission::INVITATIONS_MANAGE,
                Permission::INVITATIONS_VIEW,
                Permission::SESSIONS_MANAGE,
                Permission::SESSIONS_VIEW,
                Permission::AUDIT_VIEW,
            ],
            Role::SLUG_DIRECTOR => [
                Permission::USERS_VIEW,
                Permission::ROLES_VIEW,
                Permission::INVITATIONS_VIEW,
                Permission::SESSIONS_VIEW,
                Permission::AUDIT_VIEW,
            ],
            Role::SLUG_MANAGER => [
                Permission::USERS_VIEW,
                Permission::ROLES_VIEW,
                Permission::INVITATIONS_VIEW,
                Permission::SESSIONS_VIEW,
            ],
            Role::SLUG_RECEPTIONIST => [
                Permission::USERS_VIEW,
                Permission::SESSIONS_VIEW,
            ],
            Role::SLUG_HOUSEKEEPER => [Permission::USERS_VIEW],
            Role::SLUG_MAINTENANCE => [Permission::USERS_VIEW],
            Role::SLUG_ACCOUNTANT => [Permission::USERS_VIEW, Permission::AUDIT_VIEW],
            Role::SLUG_RATE_MANAGER => [Permission::USERS_VIEW, Permission::AUDIT_VIEW],
            Role::SLUG_NIGHT_AUDITOR => [
                Permission::USERS_VIEW,
                Permission::SESSIONS_VIEW,
                Permission::AUDIT_VIEW,
            ],
        ];

        $now = Carbon::now();
        foreach ($definitions as $roleSlug => $perms) {
            $role = $rolesBySlug[$roleSlug] ?? null;
            if ($role === null) {
                continue;
            }
            foreach ($perms as $permSlug) {
                $perm = Permission::findBySlug($permSlug);
                if ($perm === null) {
                    continue;
                }
                DB::table('role_permissions')->updateOrInsert(
                    [
                        'role_id' => $role->id,
                        'permission_id' => $perm->id,
                    ],
                    ['granted_at' => $now],
                );
            }
        }
    }

    /**
     * Seed the demo "owner" user. Bound to the Sunrise Hospitality
     * group with both a `group_admin` role grant (on the group) and
     * an `establishment_admin` grant (on the default establishment).
     */
    private function seedOwner(): void
    {
        $group = Group::where('name', 'Sunrise Hospitality')->first();
        if ($group === null) {
            // DemoDataSeeder hasn't run yet (or the group was renamed).
            // Create a minimal group so the owner always has a tenant.
            $group = Group::firstOrCreate(
                ['name' => 'Sunrise Hospitality'],
                ['country_code' => 'FR', 'legal_name' => 'Sunrise Hospitality SAS'],
            );
        }

        $establishment = Establishment::where('group_id', $group->id)
            ->orderBy('name')
            ->first();
        if ($establishment === null) {
            $establishment = Establishment::firstOrCreate(
                ['name' => 'Hôtel Sunrise Étoile', 'group_id' => $group->id],
                [
                    'country_code' => 'FR',
                    'timezone' => 'Europe/Paris',
                    'currency' => 'EUR',
                    'star_rating' => 4,
                    'category' => 'RESORT',
                    'status' => 'active',
                ],
            );
        }

        // --- The owner user ---------------------------------------------
        $owner = User::firstOrCreate(
            ['email' => 'owner@hotel-erp.local'],
            [
                'name' => 'Hélène Martin',
                // Sprint 6B-1.3: see note in PlatformSeeder seedAdmin
                // (frontend minLength=8). All seed accounts share
                // the same demo password for easy testing.
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => false,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        // --- Legacy pivot (user_establishment) -------------------------
        // `role` is the coarse legacy role slug. `active = true`,
        // `joined_at` set to now so the audit shows a recent join.
        DB::table('user_establishment')->updateOrInsert(
            [
                'user_id' => $owner->id,
                'establishment_id' => $establishment->id,
            ],
            [
                'role' => 'owner',
                'department_id' => null,
                'active' => true,
                'joined_at' => Carbon::now(),
                'left_at' => null,
                'updated_at' => Carbon::now(),
                'created_at' => Carbon::now(),
            ],
        );

        // --- Formal RBAC grants (user_roles) ----------------------------
        // We use firstOrCreate() (not updateOrCreate) because the
        // 3-column unique constraint + the eloquent
        // `updateOrCreate()` race in a nested-transaction context
        // can fire a duplicate INSERT that silently fails and
        // rolls back the parent transaction (the seeder still
        // reports "DONE" because the exception is caught at the
        // framework boundary). firstOrCreate is safe + idempotent.
        $groupAdmin = Role::where('slug', Role::SLUG_GROUP_ADMIN)->first();
        $estAdmin = Role::where('slug', Role::SLUG_ESTABLISHMENT_ADMIN)->first();

        if ($groupAdmin !== null) {
            UserRole::firstOrCreate(
                [
                    'user_id' => $owner->id,
                    'role_id' => $groupAdmin->id,
                    'establishment_id' => $establishment->id,
                ],
                [
                    'department_id' => null,
                    'granted_at' => Carbon::now(),
                    'granted_by' => null,
                    'expires_at' => null,
                    'revoked_at' => null,
                    'revoked_by' => null,
                ],
            );
        }
        if ($estAdmin !== null) {
            UserRole::firstOrCreate(
                [
                    'user_id' => $owner->id,
                    'role_id' => $estAdmin->id,
                    'establishment_id' => $establishment->id,
                ],
                [
                    'department_id' => null,
                    'granted_at' => Carbon::now(),
                    'granted_by' => null,
                    'expires_at' => null,
                    'revoked_at' => null,
                    'revoked_by' => null,
                ],
            );
        }

        // --- Reception demo user gets a receptionist role too -----------
        $reception = User::firstOrCreate(
            ['email' => 'reception@hotel-erp.local'],
            [
                'name' => 'Réceptionniste Demo',
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => false,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );
        DB::table('user_establishment')->updateOrInsert(
            [
                'user_id' => $reception->id,
                'establishment_id' => $establishment->id,
            ],
            [
                'role' => 'receptionist',
                'department_id' => null,
                'active' => true,
                'joined_at' => Carbon::now(),
                'left_at' => null,
                'updated_at' => Carbon::now(),
                'created_at' => Carbon::now(),
            ],
        );
        $recepRole = Role::findBySlug(Role::SLUG_RECEPTIONIST);
        if ($recepRole !== null) {
            UserRole::updateOrCreate(
                [
                    'user_id' => $reception->id,
                    'role_id' => $recepRole->id,
                    'establishment_id' => $establishment->id,
                ],
                [
                    'department_id' => null,
                    'granted_at' => Carbon::now(),
                    'granted_by' => null,
                    'expires_at' => null,
                    'revoked_at' => null,
                    'revoked_by' => null,
                ],
            );
        }
    }
}
