<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Identity\Enums\EstablishmentRole;
use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\RoleScope;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\Permission as PermissionModel;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use Illuminate\Database\Seeder;

/**
 * ADR-0032 — Seeder du catalogue RBAC.
 *
 * Source unique : les enums `Permission`, `VendorRole`,
 * `GroupRole`, `EstablishmentRole`. Le code ne contient AUCUN
 * slug en dur (cf. remarque utilisateur du 9 août 2026).
 *
 * Le seeder est **idempotent** : il peut être exécuté plusieurs
 * fois sans dupliquer. Il synchronise la table `permissions` et
 * les rôles catalogue (avec leurs permissions par défaut).
 *
 * Les rôles CUSTOM (créés par un client) ne sont pas du ressort
 * de ce seeder — ils sont créés via l'API admin au runtime.
 */
final class RoleAndPermissionCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->syncPermissions();
        $this->syncPlatformRoles();
        $this->syncGroupRoles();
        $this->syncEstablishmentRoles();
        $this->backfillPlatformUserRoles();
    }

    /**
     * ADR-0037 — Rattrapage : tout utilisateur portant `vendor_role`
     * sans rattachement `user_roles` plateforme actif correspondant
     * (ex. créé directement par un seeder, avant que ce mécanisme
     * n'existe) obtient un rattachement. Idempotent — ne crée rien
     * si le rattachement correct existe déjà.
     *
     * `PermissionChecker` interroge désormais `user_roles` pour le
     * périmètre plateforme (`require.permission:platform.*`) ; sans
     * ce rattrapage, tout compte seedé directement en base perdrait
     * silencieusement ses accès plateforme.
     */
    private function backfillPlatformUserRoles(): void
    {
        $now = now();

        $users = User::query()
            ->where('is_platform_admin', true)
            ->whereNotNull('vendor_role')
            ->get(['id', 'vendor_role']);

        foreach ($users as $user) {
            // `vendor_role` est casté en enum par le modèle User (voir
            // User::$casts) — déjà une instance VendorRole ici, jamais
            // une string. `tryFrom((string) ...)` levait une erreur de
            // conversion (corrigé le 18 août 2026, trouvé au premier
            // `db:seed` réellement exécuté sur cette base).
            $vendorRole = $user->vendor_role;
            if (! $vendorRole instanceof VendorRole) {
                continue;
            }

            $role = Role::query()
                ->where('slug', $vendorRole->value)
                ->where('scope', RoleScope::PLATFORM->value)
                ->where('is_custom', false)
                ->first();
            if ($role === null) {
                continue;
            }

            $hasActiveMatch = UserRole::query()
                ->where('user_id', $user->id)
                ->where('role_id', $role->id)
                ->whereNull('group_id')
                ->whereNull('establishment_id')
                ->whereNull('revoked_at')
                ->exists();
            if ($hasActiveMatch) {
                continue;
            }

            // Révoque un éventuel rattachement plateforme actif
            // périmé (pointant vers un autre rôle) avant d'en créer
            // un nouveau — un seul rattachement plateforme actif à
            // la fois.
            UserRole::query()
                ->where('user_id', $user->id)
                ->whereNull('group_id')
                ->whereNull('establishment_id')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => $now,
                    'revoked_reason' => 'Rattrapage RBAC (ADR-0037) — resynchronisation avec vendor_role.',
                ]);

            UserRole::create([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'group_id' => null,
                'establishment_id' => null,
                'granted_at' => $now,
            ]);
        }
    }

    /**
     * Synchronise la table `permissions` depuis l'enum Permission.
     * Idempotent : met à jour `scope`, `is_sensitive`, `name`,
     * `group`, `description`. Ne supprime jamais une ligne.
     */
    private function syncPermissions(): void
    {
        $now = now();

        foreach (Permission::catalog() as $permission) {
            PermissionModel::query()->updateOrCreate(
                ['slug' => $permission->value],
                [
                    'scope' => $permission->scope()->value,
                    'name' => $permission->label(),
                    'group' => $permission->uiGroup(),
                    'description' => $permission->description(),
                    'is_system' => true,
                    'is_sensitive' => $permission->isSensitive(),
                ],
            );
        }
    }

    /**
     * Rôles plateforme (catalogue fermé, éditeur uniquement).
     * Cinq rôles exclusifs (D-011, A4bis).
     */
    private function syncPlatformRoles(): void
    {
        $mapping = [
            ['enum' => VendorRole::SUPER_ADMIN, 'description' => 'Accès complet à la plateforme — gestion de l\'équipe, billing, support, technique.'],
            ['enum' => VendorRole::COMMERCIAL_EDITOR, 'description' => 'Groupes clients, pipeline, indicateurs business. Pas d\'accès support.'],
            ['enum' => VendorRole::SUPPORT_PLATFORM, 'description' => 'Tickets support clients, audit log exploitation, accès support.'],
            ['enum' => VendorRole::FINANCE_EDITOR, 'description' => 'Souscriptions, facturation SaaS, suspension pour impayé. Pas d\'accès support.'],
            ['enum' => VendorRole::ENGINEERING_PLATFORM, 'description' => 'Audit technique, feature flags, diagnostic. Accès support technique uniquement.'],
        ];

        foreach ($mapping as $row) {
            $enum = $row['enum'];
            $role = Role::query()->updateOrCreate(
                [
                    'slug' => $enum->value,
                    'scope' => RoleScope::PLATFORM->value,
                    'is_custom' => false,
                ],
                [
                    'name' => $enum->label(),
                    'description' => $row['description'],
                    'is_system' => true,
                    'priority' => $this->platformPriority($enum),
                ],
            );

            $this->syncRolePermissions($role, $this->defaultPlatformPermissionsFor($enum));
        }
    }

    /**
     * Rôles groupe (5 rôles, mutuellement compatibles).
     * Source : permissions.md §4 + ADR-0032.
     */
    private function syncGroupRoles(): void
    {
        $mapping = [
            ['enum' => GroupRole::GROUP_ADMIN, 'description' => 'Souscription, marques, établissements, rattachements, directeurs.', 'priority' => 100],
            ['enum' => GroupRole::GROUP_CONTROLLER, 'description' => 'Consolidation financière, comparatifs inter-établissements.', 'priority' => 60],
            ['enum' => GroupRole::GROUP_REVENUE_MANAGER, 'description' => 'Consolidation commerciale et tarifaire.', 'priority' => 60],
            ['enum' => GroupRole::GROUP_HR_MANAGER, 'description' => 'RH groupe, collaborateurs mutualisés.', 'priority' => 60],
            ['enum' => GroupRole::GROUP_AUDITOR, 'description' => 'Lecture seule des tableaux de bord groupe.', 'priority' => 20],
            // Rôles complémentaires (slug FR alternatif)
            ['enum' => GroupRole::CONTROLEUR_GESTION_GROUPE, 'description' => 'Consolidation financière, comparatifs inter-établissements. (slug FR alternatif de GROUP_CONTROLLER)', 'priority' => 60],
            ['enum' => GroupRole::REVENUE_MANAGER_GROUPE, 'description' => 'Consolidation commerciale et tarifaire. (slug FR alternatif de GROUP_REVENUE_MANAGER)', 'priority' => 60],
            ['enum' => GroupRole::RESPONSABLE_RH_GROUPE, 'description' => 'RH groupe, collaborateurs mutualisés. (slug FR alternatif de GROUP_HR_MANAGER)', 'priority' => 60],
            ['enum' => GroupRole::LECTEUR_CONSOLIDE, 'description' => 'Lecture seule des tableaux de bord groupe. (slug FR alternatif de GROUP_AUDITOR)', 'priority' => 20],
        ];

        foreach ($mapping as $row) {
            $enum = $row['enum'];
            $role = Role::query()->updateOrCreate(
                [
                    'slug' => $enum->value,
                    'scope' => RoleScope::GROUP->value,
                    'is_custom' => false,
                ],
                [
                    'name' => $enum->label(),
                    'description' => $row['description'],
                    'is_system' => true,
                    'priority' => $row['priority'],
                ],
            );

            $this->syncRolePermissions($role, $this->defaultGroupPermissionsFor($enum));
        }
    }

    /**
     * Rôles établissement (21 rôles, catalogue fermé).
     */
    private function syncEstablishmentRoles(): void
    {
        foreach (EstablishmentRole::catalog() as $enum) {
            $role = Role::query()->updateOrCreate(
                [
                    'slug' => $enum->value,
                    'scope' => RoleScope::ESTABLISHMENT->value,
                    'is_custom' => false,
                ],
                [
                    'name' => $enum->label(),
                    'description' => $enum->description(),
                    'is_system' => true,
                    'priority' => $this->establishmentPriority($enum),
                ],
            );

            $this->syncRolePermissions($role, $this->defaultEstablishmentPermissionsFor($enum));
        }
    }

    /**
     * Synchronise `role_permissions` pour un rôle donné.
     *
     * Pour les rôles catalogue (is_custom = false), on REPLACE
     * l'ensemble des permissions par celui de l'enum. Cela permet
     * au seeder de corriger d'éventuelles dérives et reflète la
     * nature fermée du catalogue (D-021).
     *
     * Pour les rôles custom (is_custom = true), on n'agit pas.
     */
    private function syncRolePermissions(Role $role, array $permissionSlugs): void
    {
        $now = now();
        $permissionIds = PermissionModel::query()
            ->whereIn('slug', $permissionSlugs)
            ->pluck('id')
            ->all();

        if (! $role->is_custom) {
            // Rôle catalogue : on synchronise strictement.
            $role->permissions()->sync(
                array_fill_keys($permissionIds, ['granted_at' => $now]),
            );

            return;
        }

        // Rôle custom : on n'ajoute que les manquantes.
        $existing = $role->permissions()->pluck('permissions.id')->all();
        $toAttach = array_diff($permissionIds, $existing);
        if ($toAttach !== []) {
            $role->permissions()->attach($toAttach, ['granted_at' => $now]);
        }
    }

    private function platformPriority(VendorRole $role): int
    {
        return match ($role) {
            VendorRole::SUPER_ADMIN => 100,
            default => 50,
        };
    }

    private function establishmentPriority(EstablishmentRole $role): int
    {
        return match ($role) {
            EstablishmentRole::DIRECTOR => 100,
            EstablishmentRole::ADMINISTRATOR => 90,
            EstablishmentRole::FINANCE_DIRECTOR => 80,
            EstablishmentRole::DIRECTEUR_FINANCIER => 80,
            EstablishmentRole::HEAD_RECEPTIONIST => 70,
            EstablishmentRole::CHEF_DE_RECEPTION => 70,
            EstablishmentRole::POS_LEAD => 60,
            EstablishmentRole::RESPONSABLE_POINT_DE_VENTE => 60,
            EstablishmentRole::HOUSEKEEPER_LEAD => 55,
            EstablishmentRole::MAINTENANCE_LEAD => 55,
            EstablishmentRole::NIGHT_AUDITOR => 50,
            EstablishmentRole::ACCOUNTANT => 50,
            EstablishmentRole::REVENUE_MANAGER => 50,
            EstablishmentRole::QUALITY_MANAGER => 50,
            EstablishmentRole::RESPONSABLE_QUALITE => 50,
            EstablishmentRole::HR_MANAGER => 50,
            EstablishmentRole::SECURITY_MANAGER => 50,
            EstablishmentRole::PURCHASING_MANAGER => 50,
            EstablishmentRole::STORES_MANAGER => 50,
            EstablishmentRole::RECEPTIONIST => 40,
            EstablishmentRole::SERVER => 40,
            EstablishmentRole::HOUSEKEEPER => 30,
            EstablishmentRole::MAINTENANCE_AGENT => 30,
            EstablishmentRole::CASHIER => 40,
            EstablishmentRole::SALES => 40,
            default => 30,
        };
    }

    /**
     * Permissions par défaut pour chaque rôle plateforme.
     * @return list<string>
     */
    private function defaultPlatformPermissionsFor(VendorRole $role): array
    {
        return match ($role) {
            VendorRole::SUPER_ADMIN => [
                // Toutes les permissions plateforme (gestion
                // complète de la plateforme).
                ...array_values(array_filter(
                    Permission::catalog(),
                    fn (Permission $p) => $p->scope() === RoleScope::PLATFORM,
                )),
                // Toutes les permissions groupe (le super_admin
                // est l'arbitre final sur les groupes clients).
                ...array_values(array_filter(
                    Permission::catalog(),
                    fn (Permission $p) => $p->scope() === RoleScope::GROUP,
                )),
                // Toutes les permissions établissement en lecture
                // seule, pour le support encadré (D-008, D-012, A12).
                // Les écritures passent par l'accès support explicite,
                // pas par ce rôle.
                ...array_values(array_filter(
                    Permission::catalog(),
                    fn (Permission $p) => $p->scope() === RoleScope::ESTABLISHMENT
                        && (str_ends_with($p->value, '.read')
                            || str_ends_with($p->value, '.list')
                            || str_ends_with($p->value, '.view')),
                )),
            ],
            VendorRole::COMMERCIAL_EDITOR => [
                Permission::PLATFORM_GROUP_READ->value,
                Permission::PLATFORM_GROUP_LIST->value,
                Permission::PLATFORM_SUBSCRIPTION_READ->value,
                Permission::PLATFORM_PLAN_READ->value,
            ],
            VendorRole::SUPPORT_PLATFORM => [
                Permission::PLATFORM_SUPPORT_TICKET_READ->value,
                Permission::PLATFORM_SUPPORT_TICKET_REPLY->value,
                Permission::PLATFORM_SUPPORT_TICKET_CHANGE_STATUS->value,
                Permission::PLATFORM_AUDIT_LOG_READ->value,
                Permission::PLATFORM_GROUP_READ->value,
                Permission::PLATFORM_GROUP_LIST->value,
            ],
            VendorRole::FINANCE_EDITOR => [
                Permission::PLATFORM_SUBSCRIPTION_READ->value,
                Permission::PLATFORM_SUBSCRIPTION_SUSPEND->value,
                Permission::PLATFORM_SUBSCRIPTION_REACTIVATE->value,
                Permission::PLATFORM_SUBSCRIPTION_INVOICE_READ->value,
                Permission::PLATFORM_SUBSCRIPTION_INVOICE_MANAGE->value,
                Permission::PLATFORM_SUBSCRIPTION_EXPORT_LEDGER->value,
                Permission::PLATFORM_GROUP_READ->value,
                Permission::PLATFORM_GROUP_LIST->value,
            ],
            VendorRole::ENGINEERING_PLATFORM => [
                Permission::PLATFORM_AUDIT_LOG_READ->value,
                Permission::PLATFORM_CONFIG_READ->value,
                Permission::PLATFORM_CONFIG_UPDATE->value,
                Permission::PLATFORM_GROUP_READ->value,
                Permission::PLATFORM_SUPPORT_TICKET_READ->value,
                Permission::PLATFORM_SUPPORT_TICKET_REPLY->value,
            ],
        };
    }

    /**
     * Permissions par défaut pour chaque rôle groupe.
     * @return list<string>
     */
    private function defaultGroupPermissionsFor(GroupRole $role): array
    {
        return match ($role) {
            GroupRole::GROUP_ADMIN => [
                Permission::GROUP_ESTABLISHMENT_CREATE->value,
                Permission::GROUP_ESTABLISHMENT_READ->value,
                Permission::GROUP_ESTABLISHMENT_LIST->value,
                Permission::GROUP_ESTABLISHMENT_UPDATE->value,
                Permission::GROUP_ESTABLISHMENT_ARCHIVE->value,
                Permission::GROUP_ESTABLISHMENT_RESTORE->value,
                Permission::GROUP_ESTABLISHMENT_DESIGNATE_DIRECTOR->value,
                Permission::GROUP_ESTABLISHMENT_REVOKE_DIRECTOR->value,
                Permission::GROUP_BRAND_CREATE->value,
                Permission::GROUP_BRAND_READ->value,
                Permission::GROUP_BRAND_UPDATE->value,
                Permission::GROUP_BRAND_DELETE->value,
                Permission::GROUP_BRAND_PUBLISH_MODEL->value,
                Permission::GROUP_CONTRACT_CREATE->value,
                Permission::GROUP_CONTRACT_READ->value,
                Permission::GROUP_CONTRACT_UPDATE->value,
                Permission::GROUP_CONTRACT_DELETE->value,
                Permission::GROUP_MEMBER_INVITE->value,
                Permission::GROUP_MEMBER_LIST->value,
                Permission::GROUP_MEMBER_UPDATE_ROLE->value,
                Permission::GROUP_MEMBER_REVOKE->value,
                Permission::GROUP_DIRECTORY_PROPOSE_MATCH->value,
                Permission::GROUP_DIRECTORY_VALIDATE_MATCH->value,
                Permission::GROUP_DIRECTORY_READ->value,
                Permission::GROUP_SUBSCRIPTION_READ->value,
                Permission::GROUP_SUBSCRIPTION_CHANGE_PLAN->value,
                Permission::GROUP_SUBSCRIPTION_CANCEL->value,
                Permission::GROUP_DASHBOARD_VIEW->value,
                Permission::GROUP_DASHBOARD_EXPORT->value,
                Permission::GROUP_ROLE_CREATE->value,
                Permission::GROUP_ROLE_READ->value,
                Permission::GROUP_ROLE_UPDATE->value,
                Permission::GROUP_ROLE_DELETE->value,
            ],
            GroupRole::GROUP_CONTROLLER => [
                Permission::GROUP_DASHBOARD_VIEW->value,
                Permission::GROUP_DASHBOARD_EXPORT->value,
                Permission::GROUP_ESTABLISHMENT_LIST->value,
                Permission::GROUP_ESTABLISHMENT_READ->value,
                Permission::GROUP_BRAND_READ->value,
                Permission::GROUP_CONTRACT_READ->value,
            ],
            GroupRole::GROUP_REVENUE_MANAGER => [
                Permission::GROUP_DASHBOARD_VIEW->value,
                Permission::GROUP_ESTABLISHMENT_LIST->value,
                Permission::GROUP_ESTABLISHMENT_READ->value,
                Permission::GROUP_BRAND_READ->value,
                Permission::GROUP_CONTRACT_READ->value,
                Permission::GROUP_MEMBER_LIST->value,
            ],
            GroupRole::GROUP_HR_MANAGER => [
                Permission::GROUP_MEMBER_LIST->value,
                Permission::GROUP_MEMBER_INVITE->value,
                Permission::GROUP_MEMBER_UPDATE_ROLE->value,
                Permission::GROUP_DASHBOARD_VIEW->value,
            ],
            GroupRole::GROUP_AUDITOR => [
                Permission::GROUP_DASHBOARD_VIEW->value,
                Permission::GROUP_ESTABLISHMENT_LIST->value,
                Permission::GROUP_ESTABLISHMENT_READ->value,
            ],
            // Rôles complémentaires (slug FR alternatif)
            GroupRole::CONTROLEUR_GESTION_GROUPE => [
                Permission::GROUP_DASHBOARD_VIEW->value,
                Permission::GROUP_DASHBOARD_EXPORT->value,
                Permission::GROUP_ESTABLISHMENT_LIST->value,
                Permission::GROUP_ESTABLISHMENT_READ->value,
                Permission::GROUP_BRAND_READ->value,
                Permission::GROUP_CONTRACT_READ->value,
            ],
            GroupRole::REVENUE_MANAGER_GROUPE => [
                Permission::GROUP_DASHBOARD_VIEW->value,
                Permission::GROUP_ESTABLISHMENT_LIST->value,
                Permission::GROUP_ESTABLISHMENT_READ->value,
                Permission::GROUP_BRAND_READ->value,
                Permission::GROUP_CONTRACT_READ->value,
                Permission::GROUP_MEMBER_LIST->value,
            ],
            GroupRole::RESPONSABLE_RH_GROUPE => [
                Permission::GROUP_MEMBER_LIST->value,
                Permission::GROUP_MEMBER_INVITE->value,
                Permission::GROUP_MEMBER_UPDATE_ROLE->value,
                Permission::GROUP_DASHBOARD_VIEW->value,
            ],
            GroupRole::LECTEUR_CONSOLIDE => [
                Permission::GROUP_DASHBOARD_VIEW->value,
                Permission::GROUP_ESTABLISHMENT_LIST->value,
                Permission::GROUP_ESTABLISHMENT_READ->value,
            ],
        };
    }

    /**
     * Permissions par défaut pour chaque rôle établissement.
     * @return list<string>
     */
    private function defaultEstablishmentPermissionsFor(EstablishmentRole $role): array
    {
        return match ($role) {
            // 26 août 2026 — Règle des **3 rôles les plus hauts sans
            // exception** : le `DIRECTOR` (priority 100, plus haut
            // niveau établissement) porte **TOUTES** les permissions
            // de son scope, sans exclusion. Auparavant, deux
            // permissions lui étaient refusées
            // (`ESTABLISHMENT_ROLE_DELETE` et
            // `ESTABLISHMENT_PERMISSION_OVERRIDE`) au profit du
            // `ADMINISTRATOR` (priority 90) — incohérent avec la
            // note du code ligne ~810 qui dit elle-même « réservé
            // au directeur ». C'est corrigé : le directeur a tout,
            // l'administrateur conserve son lot de permissions
            // spécifiques mais ne détient plus l'exclusivité.
            EstablishmentRole::DIRECTOR => $this->allEstablishmentPermissions(),
            EstablishmentRole::ADMINISTRATOR => $this->adminPermissions(),
            EstablishmentRole::HEAD_RECEPTIONIST => [
                Permission::ESTABLISHMENT_RESERVATION_READ->value,
                Permission::ESTABLISHMENT_RESERVATION_LIST->value,
                Permission::ESTABLISHMENT_RESERVATION_CREATE->value,
                Permission::ESTABLISHMENT_RESERVATION_UPDATE->value,
                Permission::ESTABLISHMENT_RESERVATION_CONFIRM->value,
                Permission::ESTABLISHMENT_RESERVATION_CANCEL->value,
                Permission::ESTABLISHMENT_RESERVATION_NO_SHOW->value,
                Permission::ESTABLISHMENT_RESERVATION_EXTEND->value,
                Permission::ESTABLISHMENT_RESERVATION_TRANSFER->value,
                Permission::ESTABLISHMENT_RESERVATION_TAKE_GUARANTEE->value,
                Permission::ESTABLISHMENT_RESERVATION_CHECK_IN->value,
                Permission::ESTABLISHMENT_RESERVATION_CHECK_OUT->value,
                Permission::ESTABLISHMENT_RESERVATION_APPLY_OVERRIDE->value,
                Permission::ESTABLISHMENT_GUEST_READ->value,
                Permission::ESTABLISHMENT_GUEST_LIST->value,
                Permission::ESTABLISHMENT_GUEST_CREATE->value,
                Permission::ESTABLISHMENT_GUEST_UPDATE->value,
                Permission::ESTABLISHMENT_GUEST_BLACKLIST->value,
                Permission::ESTABLISHMENT_GUEST_LIFT_BLACKLIST->value,
                Permission::ESTABLISHMENT_GUEST_MERGE->value,
                Permission::ESTABLISHMENT_ROOM_READ->value,
                Permission::ESTABLISHMENT_ROOM_LIST->value,
                Permission::ESTABLISHMENT_ROOM_CHANGE_STATUS->value,
                Permission::ESTABLISHMENT_ROOM_ASSIGN->value,
                Permission::ESTABLISHMENT_FOLIO_READ->value,
                Permission::ESTABLISHMENT_FOLIO_IMPUTE->value,
                Permission::ESTABLISHMENT_FOLIO_CLOSE->value,
                Permission::ESTABLISHMENT_PAYMENT_RECORD->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_LIST->value,
                Permission::ESTABLISHMENT_CONFIG_READ->value,
                // Chantier 6 (23 août 2026) — M39 fiche §8 : « Déposer
                // un document — selon la catégorie : réception (ID) »,
                // « Consulter une pièce d'identité client — rôle
                // habilité ». Aucune des sept permissions M39 n'était
                // assignée à aucun rôle du catalogue : le module était
                // inatteignable par tout utilisateur réel malgré ses
                // 21 tests Pest verts (qui contournent le RBAC HTTP).
                Permission::ESTABLISHMENT_DOCUMENT_CREATE->value,
                Permission::ESTABLISHMENT_DOCUMENT_READ->value,
                Permission::ESTABLISHMENT_DOCUMENT_LIST->value,
                Permission::ESTABLISHMENT_DOCUMENT_DOWNLOAD->value,
                Permission::ESTABLISHMENT_DOCUMENT_VIEW_SENSITIVE->value,
            ],
            EstablishmentRole::RECEPTIONIST => [
                Permission::ESTABLISHMENT_RESERVATION_READ->value,
                Permission::ESTABLISHMENT_RESERVATION_LIST->value,
                Permission::ESTABLISHMENT_RESERVATION_CREATE->value,
                Permission::ESTABLISHMENT_RESERVATION_UPDATE->value,
                Permission::ESTABLISHMENT_RESERVATION_CONFIRM->value,
                Permission::ESTABLISHMENT_RESERVATION_CHECK_IN->value,
                Permission::ESTABLISHMENT_RESERVATION_CHECK_OUT->value,
                Permission::ESTABLISHMENT_GUEST_READ->value,
                Permission::ESTABLISHMENT_GUEST_LIST->value,
                Permission::ESTABLISHMENT_GUEST_CREATE->value,
                Permission::ESTABLISHMENT_GUEST_UPDATE->value,
                Permission::ESTABLISHMENT_ROOM_READ->value,
                Permission::ESTABLISHMENT_ROOM_LIST->value,
                Permission::ESTABLISHMENT_ROOM_CHANGE_STATUS->value,
                Permission::ESTABLISHMENT_ROOM_ASSIGN->value,
                Permission::ESTABLISHMENT_FOLIO_READ->value,
                Permission::ESTABLISHMENT_FOLIO_IMPUTE->value,
                Permission::ESTABLISHMENT_PAYMENT_RECORD->value,
                // Chantier 6 (23 août 2026) — voir note ci-dessus
                // (HEAD_RECEPTIONIST) : même besoin, même catégorie.
                Permission::ESTABLISHMENT_DOCUMENT_CREATE->value,
                Permission::ESTABLISHMENT_DOCUMENT_READ->value,
                Permission::ESTABLISHMENT_DOCUMENT_LIST->value,
                Permission::ESTABLISHMENT_DOCUMENT_DOWNLOAD->value,
                Permission::ESTABLISHMENT_DOCUMENT_VIEW_SENSITIVE->value,
            ],
            EstablishmentRole::NIGHT_AUDITOR => [
                Permission::ESTABLISHMENT_RESERVATION_READ->value,
                Permission::ESTABLISHMENT_RESERVATION_LIST->value,
                Permission::ESTABLISHMENT_RESERVATION_CHECK_IN->value,
                Permission::ESTABLISHMENT_RESERVATION_CHECK_OUT->value,
                Permission::ESTABLISHMENT_ROOM_READ->value,
                Permission::ESTABLISHMENT_ROOM_LIST->value,
                Permission::ESTABLISHMENT_FOLIO_READ->value,
                Permission::ESTABLISHMENT_FOLIO_CLOSE->value,
                Permission::ESTABLISHMENT_CASHIER_OPEN_SESSION->value,
                Permission::ESTABLISHMENT_CASHIER_CLOSE_SESSION->value,
                Permission::ESTABLISHMENT_CASHIER_Z_REPORT->value,
                Permission::ESTABLISHMENT_PAYMENT_RECORD->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_LIST->value,
                Permission::ESTABLISHMENT_AUDIT_LOG_READ->value,
            ],
            EstablishmentRole::HOUSEKEEPER_LEAD => [
                Permission::ESTABLISHMENT_HOUSEKEEPING_READ->value,
                Permission::ESTABLISHMENT_HOUSEKEEPING_PLAN->value,
                Permission::ESTABLISHMENT_HOUSEKEEPING_ASSIGN->value,
                Permission::ESTABLISHMENT_HOUSEKEEPING_INSPECT->value,
                Permission::ESTABLISHMENT_HOUSEKEEPING_REJECT->value,
                Permission::ESTABLISHMENT_ROOM_READ->value,
                Permission::ESTABLISHMENT_ROOM_LIST->value,
                Permission::ESTABLISHMENT_ROOM_CHANGE_STATUS->value,
                Permission::ESTABLISHMENT_MINIBAR_DECLARE->value,
            ],
            EstablishmentRole::HOUSEKEEPER => [
                Permission::ESTABLISHMENT_HOUSEKEEPING_READ->value,
                Permission::ESTABLISHMENT_ROOM_CHANGE_STATUS->value,
                Permission::ESTABLISHMENT_MINIBAR_DECLARE->value,
            ],
            EstablishmentRole::MAINTENANCE_LEAD => [
                Permission::ESTABLISHMENT_MAINTENANCE_READ->value,
                Permission::ESTABLISHMENT_MAINTENANCE_CREATE->value,
                Permission::ESTABLISHMENT_MAINTENANCE_RESOLVE->value,
                Permission::ESTABLISHMENT_MAINTENANCE_CLOSE->value,
                Permission::ESTABLISHMENT_ROOM_READ->value,
                Permission::ESTABLISHMENT_ROOM_LIST->value,
                Permission::ESTABLISHMENT_ROOM_BLOCK->value,
            ],
            EstablishmentRole::MAINTENANCE_AGENT => [
                Permission::ESTABLISHMENT_MAINTENANCE_READ->value,
                Permission::ESTABLISHMENT_MAINTENANCE_RESOLVE->value,
                Permission::ESTABLISHMENT_ROOM_READ->value,
            ],
            EstablishmentRole::POS_LEAD => [
                Permission::ESTABLISHMENT_POS_OPEN_SALE->value,
                Permission::ESTABLISHMENT_POS_ADD_LINE->value,
                Permission::ESTABLISHMENT_POS_VOID_LINE->value,
                Permission::ESTABLISHMENT_POS_SETTLE->value,
                Permission::ESTABLISHMENT_POS_TRANSFER_TO_FOLIO->value,
                Permission::ESTABLISHMENT_POS_CANCEL_SALE->value,
                Permission::ESTABLISHMENT_POS_APPLY_ADJUSTMENT->value,
                Permission::ESTABLISHMENT_CASHIER_OPEN_SESSION->value,
                Permission::ESTABLISHMENT_CASHIER_CLOSE_SESSION->value,
                Permission::ESTABLISHMENT_CASHIER_DECLARE_GAP->value,
                Permission::ESTABLISHMENT_CASHIER_Z_REPORT->value,
                Permission::ESTABLISHMENT_ROOM_SERVICE_CREATE->value,
            ],
            EstablishmentRole::SERVER => [
                Permission::ESTABLISHMENT_POS_OPEN_SALE->value,
                Permission::ESTABLISHMENT_POS_ADD_LINE->value,
                Permission::ESTABLISHMENT_POS_SETTLE->value,
                Permission::ESTABLISHMENT_POS_TRANSFER_TO_FOLIO->value,
                Permission::ESTABLISHMENT_ROOM_SERVICE_CREATE->value,
            ],
            EstablishmentRole::FINANCE_DIRECTOR => [
                Permission::ESTABLISHMENT_PAYMENT_RECORD->value,
                Permission::ESTABLISHMENT_PAYMENT_REFUND->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_LIST->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_REMIND->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_WRITE_OFF->value,
                Permission::ESTABLISHMENT_INVOICE_ISSUE->value,
                Permission::ESTABLISHMENT_INVOICE_CREDIT_NOTE->value,
                Permission::ESTABLISHMENT_FOLIO_CLOSE->value,
                Permission::ESTABLISHMENT_ACCOUNTING_READ->value,
                Permission::ESTABLISHMENT_ACCOUNTING_POST->value,
                Permission::ESTABLISHMENT_ACCOUNTING_EXPORT_FEC->value,
                Permission::ESTABLISHMENT_AUDIT_LOG_READ->value,
                // M12 — « ouvrir un compte débiteur »/« fixer une
                // limite de crédit » suppose de retrouver le
                // partenaire concerné.
                Permission::ESTABLISHMENT_PARTNER_LIST->value,
                Permission::ESTABLISHMENT_PARTNER_READ->value,
            ],
            EstablishmentRole::ACCOUNTANT => [
                Permission::ESTABLISHMENT_PAYMENT_RECORD->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_LIST->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_REMIND->value,
                Permission::ESTABLISHMENT_INVOICE_ISSUE->value,
                Permission::ESTABLISHMENT_INVOICE_READ->value,
                Permission::ESTABLISHMENT_INVOICE_DOWNLOAD_PDF->value,
                Permission::ESTABLISHMENT_FOLIO_READ->value,
                Permission::ESTABLISHMENT_FOLIO_CLOSE->value,
                Permission::ESTABLISHMENT_ACCOUNTING_READ->value,
                Permission::ESTABLISHMENT_ACCOUNTING_POST->value,
                Permission::ESTABLISHMENT_ACCOUNTING_EXPORT_FEC->value,
            ],
            EstablishmentRole::CASHIER => [
                Permission::ESTABLISHMENT_CASHIER_OPEN_SESSION->value,
                Permission::ESTABLISHMENT_CASHIER_CLOSE_SESSION->value,
                Permission::ESTABLISHMENT_CASHIER_DECLARE_GAP->value,
                Permission::ESTABLISHMENT_CASHIER_Z_REPORT->value,
                Permission::ESTABLISHMENT_PAYMENT_RECORD->value,
            ],
            EstablishmentRole::REVENUE_MANAGER => [
                Permission::ESTABLISHMENT_CONFIG_READ->value,
                Permission::ESTABLISHMENT_RATE_UPDATE->value,
                Permission::ESTABLISHMENT_POLICY_UPDATE->value,
                Permission::ESTABLISHMENT_RESERVATION_READ->value,
                Permission::ESTABLISHMENT_RESERVATION_LIST->value,
                Permission::ESTABLISHMENT_DASHBOARD_VIEW->value,
                // M12 — « négocier une grille tarifaire » : le revenue
                // manager pose et ajuste les contrats partenaire.
                Permission::ESTABLISHMENT_PARTNER_LIST->value,
                Permission::ESTABLISHMENT_PARTNER_READ->value,
                Permission::ESTABLISHMENT_PARTNER_CONTRACT_LIST->value,
                Permission::ESTABLISHMENT_PARTNER_CONTRACT_CREATE->value,
                Permission::ESTABLISHMENT_PARTNER_CONTRACT_UPDATE->value,
            ],
            EstablishmentRole::SALES => [
                Permission::ESTABLISHMENT_RESERVATION_READ->value,
                Permission::ESTABLISHMENT_RESERVATION_LIST->value,
                Permission::ESTABLISHMENT_GUEST_READ->value,
                Permission::ESTABLISHMENT_GUEST_LIST->value,
                // M12 — « créer un partenaire et un contrat » /
                // « consulter la production ».
                Permission::ESTABLISHMENT_PARTNER_LIST->value,
                Permission::ESTABLISHMENT_PARTNER_READ->value,
                Permission::ESTABLISHMENT_PARTNER_CREATE->value,
                Permission::ESTABLISHMENT_PARTNER_UPDATE->value,
                Permission::ESTABLISHMENT_PARTNER_CONTRACT_LIST->value,
                Permission::ESTABLISHMENT_PARTNER_CONTRACT_CREATE->value,
            ],
            EstablishmentRole::STORES_MANAGER => [
                Permission::ESTABLISHMENT_INVENTORY_READ->value,
                Permission::ESTABLISHMENT_INVENTORY_MOVE->value,
                Permission::ESTABLISHMENT_INVENTORY_TRANSFER->value,
                Permission::ESTABLISHMENT_INVENTORY_COUNT->value,
            ],
            EstablishmentRole::PURCHASING_MANAGER => [
                Permission::ESTABLISHMENT_PURCHASING_REQUEST->value,
                Permission::ESTABLISHMENT_PURCHASING_APPROVE->value,
                Permission::ESTABLISHMENT_PURCHASING_RECEIVE->value,
                Permission::ESTABLISHMENT_PURCHASING_THREE_WAY_MATCH->value,
                Permission::ESTABLISHMENT_PURCHASING_PAY->value,
            ],
            EstablishmentRole::HR_MANAGER => [
                Permission::ESTABLISHMENT_USER_LIST->value,
                Permission::ESTABLISHMENT_USER_INVITE->value,
                Permission::ESTABLISHMENT_USER_UPDATE->value,
                Permission::ESTABLISHMENT_USER_REVOKE->value,
                Permission::ESTABLISHMENT_TERMINAL_ENROLL->value,
                Permission::ESTABLISHMENT_TERMINAL_REVOKE->value,
            ],
            EstablishmentRole::QUALITY_MANAGER => [
                Permission::ESTABLISHMENT_GUEST_READ->value,
                Permission::ESTABLISHMENT_GUEST_LIST->value,
                Permission::ESTABLISHMENT_CONFIG_READ->value,
            ],
            EstablishmentRole::RESPONSABLE_QUALITE => [
                Permission::ESTABLISHMENT_GUEST_READ->value,
                Permission::ESTABLISHMENT_GUEST_LIST->value,
                Permission::ESTABLISHMENT_CONFIG_READ->value,
            ],
            EstablishmentRole::SECURITY_MANAGER => [
                Permission::ESTABLISHMENT_AUDIT_LOG_READ->value,
            ],
            // Rôles complémentaires (slug FR alternatif)
            EstablishmentRole::CHEF_DE_RECEPTION => [
                Permission::ESTABLISHMENT_RESERVATION_READ->value,
                Permission::ESTABLISHMENT_RESERVATION_LIST->value,
                Permission::ESTABLISHMENT_RESERVATION_CREATE->value,
                Permission::ESTABLISHMENT_RESERVATION_UPDATE->value,
                Permission::ESTABLISHMENT_RESERVATION_CONFIRM->value,
                Permission::ESTABLISHMENT_RESERVATION_CANCEL->value,
                Permission::ESTABLISHMENT_RESERVATION_NO_SHOW->value,
                Permission::ESTABLISHMENT_RESERVATION_EXTEND->value,
                Permission::ESTABLISHMENT_RESERVATION_TRANSFER->value,
                Permission::ESTABLISHMENT_RESERVATION_TAKE_GUARANTEE->value,
                Permission::ESTABLISHMENT_RESERVATION_CHECK_IN->value,
                Permission::ESTABLISHMENT_RESERVATION_CHECK_OUT->value,
                Permission::ESTABLISHMENT_RESERVATION_APPLY_OVERRIDE->value,
                Permission::ESTABLISHMENT_GUEST_READ->value,
                Permission::ESTABLISHMENT_GUEST_LIST->value,
                Permission::ESTABLISHMENT_GUEST_CREATE->value,
                Permission::ESTABLISHMENT_GUEST_UPDATE->value,
                Permission::ESTABLISHMENT_GUEST_BLACKLIST->value,
                Permission::ESTABLISHMENT_GUEST_LIFT_BLACKLIST->value,
                Permission::ESTABLISHMENT_GUEST_MERGE->value,
                Permission::ESTABLISHMENT_ROOM_READ->value,
                Permission::ESTABLISHMENT_ROOM_LIST->value,
                Permission::ESTABLISHMENT_ROOM_CHANGE_STATUS->value,
                Permission::ESTABLISHMENT_ROOM_ASSIGN->value,
                Permission::ESTABLISHMENT_FOLIO_READ->value,
                Permission::ESTABLISHMENT_FOLIO_IMPUTE->value,
                Permission::ESTABLISHMENT_FOLIO_CLOSE->value,
                Permission::ESTABLISHMENT_PAYMENT_RECORD->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_LIST->value,
                Permission::ESTABLISHMENT_CONFIG_READ->value,
            ],
            EstablishmentRole::RESPONSABLE_POINT_DE_VENTE => [
                Permission::ESTABLISHMENT_POS_OPEN_SALE->value,
                Permission::ESTABLISHMENT_POS_ADD_LINE->value,
                Permission::ESTABLISHMENT_POS_VOID_LINE->value,
                Permission::ESTABLISHMENT_POS_SETTLE->value,
                Permission::ESTABLISHMENT_POS_TRANSFER_TO_FOLIO->value,
                Permission::ESTABLISHMENT_POS_CANCEL_SALE->value,
                Permission::ESTABLISHMENT_POS_APPLY_ADJUSTMENT->value,
                Permission::ESTABLISHMENT_CASHIER_OPEN_SESSION->value,
                Permission::ESTABLISHMENT_CASHIER_CLOSE_SESSION->value,
                Permission::ESTABLISHMENT_CASHIER_DECLARE_GAP->value,
                Permission::ESTABLISHMENT_CASHIER_Z_REPORT->value,
            ],
            EstablishmentRole::DIRECTEUR_FINANCIER => [
                Permission::ESTABLISHMENT_PAYMENT_RECORD->value,
                Permission::ESTABLISHMENT_PAYMENT_REFUND->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_LIST->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_REMIND->value,
                Permission::ESTABLISHMENT_PAYMENT_RECEIVABLE_WRITE_OFF->value,
                Permission::ESTABLISHMENT_INVOICE_ISSUE->value,
                Permission::ESTABLISHMENT_INVOICE_CREDIT_NOTE->value,
                Permission::ESTABLISHMENT_FOLIO_CLOSE->value,
                Permission::ESTABLISHMENT_ACCOUNTING_READ->value,
                Permission::ESTABLISHMENT_ACCOUNTING_POST->value,
                Permission::ESTABLISHMENT_ACCOUNTING_EXPORT_FEC->value,
                Permission::ESTABLISHMENT_AUDIT_LOG_READ->value,
                Permission::ESTABLISHMENT_PARTNER_LIST->value,
                Permission::ESTABLISHMENT_PARTNER_READ->value,
            ],
        };
    }

    /**
     * Toutes les permissions du scope établissement, sans exception.
     * Utilisé pour le rôle `DIRECTOR` (le plus haut niveau, priority 100)
     * — le directeur d'établissement a accès à tout, comme l'owner
     * a accès à tout au niveau groupe et le super_admin a accès à
     * tout au niveau plateforme.
     *
     * @return list<string>
     */
    private function allEstablishmentPermissions(): array
    {
        return array_map(
            fn (Permission $p): string => $p->value,
            array_values(array_filter(
                Permission::catalog(),
                fn (Permission $p) => $p->scope() === RoleScope::ESTABLISHMENT,
            )),
        );
    }

    /**
     * Permissions administrateur — complète la configuration
     * locale + utilisateurs + rôles. Avant le 26 août 2026, ce rôle
     * était **le seul** à porter `ESTABLISHMENT_ROLE_DELETE` et
     * `ESTABLISHMENT_PERMISSION_OVERRIDE` — incohérent avec la
     * note ci-dessous qui précisait « réservé au directeur ».
     * Depuis le 26 août 2026, le directeur porte ces permissions
     * (cf. {@see allEstablishmentPermissions()}) et
     * l'administrateur les conserve aussi. C'est un élargissement
     * non restrictif : aucun rôle ne perd de permission.
     *
     * @return list<string>
     */
    private function adminPermissions(): array
    {
        return [
            // Configuration locale
            Permission::ESTABLISHMENT_CONFIG_READ->value,
            Permission::ESTABLISHMENT_CONFIG_UPDATE->value,
            Permission::ESTABLISHMENT_TAX_UPDATE->value,
            Permission::ESTABLISHMENT_POLICY_UPDATE->value,
            Permission::ESTABLISHMENT_RATE_UPDATE->value,
            Permission::ESTABLISHMENT_DOCUMENT_TEMPLATE_UPDATE->value,
            // Personnel et terminaux
            Permission::ESTABLISHMENT_USER_LIST->value,
            Permission::ESTABLISHMENT_USER_INVITE->value,
            Permission::ESTABLISHMENT_USER_UPDATE->value,
            Permission::ESTABLISHMENT_USER_REVOKE->value,
            Permission::ESTABLISHMENT_TERMINAL_ENROLL->value,
            Permission::ESTABLISHMENT_TERMINAL_REVOKE->value,
            // Rôles
            Permission::ESTABLISHMENT_ROLE_CREATE->value,
            Permission::ESTABLISHMENT_ROLE_READ->value,
            Permission::ESTABLISHMENT_ROLE_UPDATE->value,
            Permission::ESTABLISHMENT_ROLE_DELETE->value,
            Permission::ESTABLISHMENT_PERMISSION_OVERRIDE->value,
            // Lecture exploitation
            Permission::ESTABLISHMENT_ROOM_READ->value,
            Permission::ESTABLISHMENT_ROOM_LIST->value,
            Permission::ESTABLISHMENT_RESERVATION_READ->value,
            Permission::ESTABLISHMENT_RESERVATION_LIST->value,
            Permission::ESTABLISHMENT_GUEST_READ->value,
            Permission::ESTABLISHMENT_GUEST_LIST->value,
            Permission::ESTABLISHMENT_AUDIT_LOG_READ->value,
            // Inventaire (M34) — l'administrateur doit pouvoir gérer
            // les articles, les magasins, les mouvements et les
            // inventaires sur son établissement (chantier audit M34).
            Permission::ESTABLISHMENT_INVENTORY_READ->value,
            Permission::ESTABLISHMENT_INVENTORY_MOVE->value,
            Permission::ESTABLISHMENT_INVENTORY_TRANSFER->value,
            Permission::ESTABLISHMENT_INVENTORY_COUNT->value,
        ];
    }
}
