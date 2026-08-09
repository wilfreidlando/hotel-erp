<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Identity\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * First owner user (Module 4), pour la démo et l'épreuve manuelle
 * des portails.
 *
 *   owner@hotel-erp.local / Demo1234!
 *   bound to the Sunrise Hospitality group with :
 *     - un rattachement `user_groups` (role_slug group_admin) — périmètre groupe
 *     - un rôle `user_roles` (establishment_admin) sur l'établissement — périmètre établissement
 *     - une ligne `user_establishment` legacy
 *
 * Écart trouvé le 9 août 2026 (session parcours-portails) : ce
 * fichier référençait un catalogue de rôles/permissions codé en
 * dur (`Role::SLUG_*`, `Permission::USERS_MANAGE`, …) qui n'a
 * jamais existé comme constantes de classe — code mort depuis le
 * passage au catalogue enum de l'ADR-0032. Le catalogue réel est
 * désormais seedé par `RoleAndPermissionCatalogSeeder` (appelé
 * avant ce seeder dans `DatabaseSeeder`). Ce fichier ne fait plus
 * que créer les comptes de démonstration et leurs rattachements,
 * en référençant les rôles catalogue par leur slug d'enum réel.
 * Voir M-EX-01 (backlog synthèse 8.5).
 *
 * Idempotent: every entry uses `firstOrCreate` / `updateOrCreate`.
 * MUST run inside a transaction with `app.bypass_rls = true` (set
 * by the seeder orchestration in DatabaseSeeder).
 */
class IdentitySeeder extends Seeder
{
    public function run(): void
    {
        $this->seedOwner();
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

        // --- Rôle établissement (catalogue ADR-0032) ---------------------
        // Un rôle groupe (group_admin) ne vit JAMAIS dans `user_roles`
        // (P4 — non-transitivité) : seul `user_groups` porte le
        // périmètre groupe, voir plus bas.
        $estAdmin = Role::query()
            ->where('slug', EstablishmentRole::ADMINISTRATOR->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->where('is_custom', false)
            ->first();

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

        // --- Rattachement périmètre groupe (user_groups) -----------------
        // Écart trouvé le 9 août 2026 (session parcours-portails) :
        // aucun compte seedé ne portait de ligne `user_groups`, or
        // `EnsureGroupContext` / `GroupAuthController` n'acceptent que
        // les comptes ayant un rattachement actif — sans cette ligne,
        // impossible de se connecter au portail groupe. Voir M-EX-01.
        UserEstablishmentGroup::firstOrCreate(
            [
                'user_id' => $owner->id,
                'group_id' => $group->id,
                'role_slug' => GroupRole::GROUP_ADMIN->value,
            ],
            [
                'active' => true,
                'joined_at' => Carbon::now(),
                'left_at' => null,
                'granted_by' => null,
                'revoked_by' => null,
                'revoked_at' => null,
                'revoked_reason' => null,
            ],
        );

        // --- Rôle groupe (catalogue ADR-0032, user_roles.group_id) -------
        // Écart trouvé le 9 août 2026 (session parcours-portails), plus
        // profond que le précédent : `user_groups` (ci-dessus) contrôle
        // l'ÉLIGIBILITÉ à se connecter au portail groupe, mais
        // `PermissionChecker::computeEffectivePermissions` (le moteur
        // RBAC réel, ADR-0032) lit exclusivement `user_roles` filtré
        // par `group_id`/`establishment_id` — il ignore totalement
        // `user_groups`. Deux mécanismes parallèles et déconnectés :
        // un compte peut se connecter au portail groupe (via
        // user_groups) et se voir refuser TOUTE permission (via
        // user_roles), ce qui est exactement ce qui se produisait ici.
        // Faute d'ADR tranchant lequel des deux doit être la source de
        // vérité, ce seeder alimente maintenant les deux, à l'identique
        // de ce que fait déjà seedOwner() côté établissement. Voir
        // M-EX-05 (backlog synthèse 8.5) — question à arbitrer avant le
        // prochain chantier qui touche au RBAC groupe.
        $groupAdminCatalogRole = Role::query()
            ->where('slug', GroupRole::GROUP_ADMIN->value)
            ->where('scope', RoleScope::GROUP->value)
            ->where('is_custom', false)
            ->first();
        if ($groupAdminCatalogRole !== null) {
            UserRole::firstOrCreate(
                [
                    'user_id' => $owner->id,
                    'role_id' => $groupAdminCatalogRole->id,
                    'group_id' => $group->id,
                ],
                [
                    'establishment_id' => null,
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
        $recepRole = Role::query()
            ->where('slug', EstablishmentRole::RECEPTIONIST->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->where('is_custom', false)
            ->first();
        if ($recepRole !== null) {
            UserRole::firstOrCreate(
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
