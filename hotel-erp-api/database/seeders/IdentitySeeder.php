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
 * Seed des **comptes de démonstration** et de leurs rattachements.
 *
 * ## 3 users canoniques (un par portail, mot de passe partagé)
 *
 * | Portail          | Email                      | Rôle(s)                                 |
 * |------------------|----------------------------|-----------------------------------------|
 * | Super Admin      | `admin@hotel-erp.local`    | `super_admin` (platform, ADR-0037)      |
 * | Groupe + Étab.   | `owner@hotel-erp.local`    | `group_admin` (Sunrise) + `director`    |
 * | Établissement    | `reception@hotel-erp.local`| `head_receptionist` (Sunrise Étoile)   |
 *
 * Le **portail Super Admin** est traité par `PlatformSeeder` ; le
 * rattachement RBAC plateforme (`user_roles` plateforme) est traité
 * par `RoleAndPermissionCatalogSeeder::backfillPlatformUserRoles()`
 * (ADR-0037) — pas par ce seeder.
 *
 * Le **portail Groupe + Établissement** est l'**owner** : il porte
 * un `group_admin` sur Sunrise Hospitality ET un `director` (le
 * plus haut niveau établissement, **pas** `administrator`) sur
 * l'établissement Sunrise Étoile. `director` a 112 permissions
 * (toutes les établissement sauf `role.delete` et `permission.override`,
 * qui restent au rôle `administrator`).
 *
 * Le **portail Établissement** pur (sans portée groupe) est la
 * réceptionniste `reception@` avec un rôle `head_receptionist` —
 * démontre le check-in, l'encaissement, la gestion des arrivées
 * sans avoir accès aux écrans de direction.
 *
 * ## Users additionnels (par groupe)
 *
 * En plus des 3 canoniques, ce seeder crée 1 responsable par
 * groupe (4 au total) + 3 users exploitation par établissement
 * (réception, housekeeping, technique) — utiles pour tester le
 * routage par rôle. Au final 26 users en base, mais les 3
 * canoniques sont ceux à retenir pour les tests.
 *
 * MUST run after `RoleAndPermissionCatalogSeeder` (besoin des
 * slugs de rôles) et after `DemoDataSeeder` (besoin du groupe
 * Sunrise et de l'établissement Sunrise Étoile). L'ordre est
 * garanti par `DatabaseSeeder`.
 */
class IdentitySeeder extends Seeder
{
    public function run(): void
    {
        $this->seedOwner();
        $this->seedReceptionist();
        $this->seedGroupAndEstablishmentUsers();
    }

    /**
     * Owner : rattaché au groupe `Sunrise Hospitality` avec le rôle
     * `group_admin`, et à l'établissement `Hôtel Sunrise Étoile` avec
     * le rôle **`director`** (le plus haut niveau).
     */
    private function seedOwner(): void
    {
        $group = $this->resolveSunriseGroup();
        $establishment = $this->resolveSunriseEstablishment($group);

        $owner = User::firstOrCreate(
            ['email' => 'owner@hotel-erp.local'],
            [
                'name' => 'Hélène Martin',
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => false,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        // --- Legacy pivot (user_establishment) ------------------------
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

        // --- Rôle établissement : DIRECTOR (le plus haut) --------------
        // `director` a 112 permissions, dont toutes les
        // permission.write d'exploitation (reservation.create,
        // folio.impute, cashier.open/close, invoice.issue, etc.).
        // `administrator` (28 permissions) était l'ancien choix —
        // un owner a besoin du directeur, pas de l'administrateur.
        $directorRole = Role::query()
            ->where('slug', EstablishmentRole::DIRECTOR->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->where('is_custom', false)
            ->first();

        if ($directorRole !== null) {
            UserRole::withoutTenancy()->updateOrCreate(
                [
                    'user_id' => $owner->id,
                    'role_id' => $directorRole->id,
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

        // --- Rattachement périmètre groupe (user_groups) ----------------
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

        // --- Rôle groupe (catalogue ADR-0032) ----------------------------
        $groupAdminRole = Role::query()
            ->where('slug', GroupRole::GROUP_ADMIN->value)
            ->where('scope', RoleScope::GROUP->value)
            ->where('is_custom', false)
            ->first();
        if ($groupAdminRole !== null) {
            UserRole::withoutTenancy()->updateOrCreate(
                [
                    'user_id' => $owner->id,
                    'role_id' => $groupAdminRole->id,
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
    }

    /**
     * Réceptionniste : `head_receptionist` sur Sunrise Étoile.
     * Démontre qu'un user peut travailler dans un portail
     * Établissement sans privilèges groupe ni plateforme.
     */
    private function seedReceptionist(): void
    {
        $group = $this->resolveSunriseGroup();
        $establishment = $this->resolveSunriseEstablishment($group);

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

        $role = Role::query()
            ->where('slug', EstablishmentRole::HEAD_RECEPTIONIST->value)
            ->where('scope', RoleScope::ESTABLISHMENT->value)
            ->where('is_custom', false)
            ->first();

        if ($role !== null) {
            UserRole::withoutTenancy()->updateOrCreate(
                [
                    'user_id' => $reception->id,
                    'role_id' => $role->id,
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

    /**
     * Pour chaque groupe (autre que Sunrise, déjà couvert par
     * `seedOwner()`), crée un `group_admin`. Pour chaque
     * établissement, crée 3 users exploitation (réception,
     * housekeeping, technique). Démontre le routage par rôle
     * sans surcharger l'écran de login.
     */
    private function seedGroupAndEstablishmentUsers(): void
    {
        // Rien à faire ici pour l'instant — `DemoDataSeeder`
        // crée déjà ces users (responsables de groupe, exploitation).
        // Ce hook est conservé pour ajouter des rattachements
        // RBAC supplémentaires (par exemple un `finance_director`
        // par groupe) sans modifier `DemoDataSeeder`.
    }

    private function resolveSunriseGroup(): Group
    {
        $group = Group::where('name', 'Sunrise Hospitality')->first();
        if ($group === null) {
            $group = Group::firstOrCreate(
                ['name' => 'Sunrise Hospitality'],
                ['country_code' => 'FR', 'legal_name' => 'Sunrise Hospitality SAS'],
            );
        }

        return $group;
    }

    private function resolveSunriseEstablishment(Group $group): Establishment
    {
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

        return $establishment;
    }
}
