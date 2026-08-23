<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| API Routes — Groupe (siège client)
|--------------------------------------------------------------------------
|
| Surface /api/v1/group/* — responsable de groupe et rôles groupe.
| Middleware : auth:sanctum + group.context (vérifie que l'utilisateur
| a un rattachement de périmètre groupe sur le group_id ciblé).
|
| Ce qui se gère ici :
|   - Identité du groupe (raison sociale, pays, devise de consolidation)
|   - Établissements du groupe (création, cycle de vie)
|   - Marques (attribut de regroupement, D-006)
|   - Modèles publiés (publication/adoption, D-018)
|   - Contrats-cadres B2B (négociation groupe)
|   - Désignation des directeurs d'établissement (G4, D-020)
|   - Annuaire de correspondance client (D-009, D-035)
|   - Consolidation (BI multi-établissements)
|   - Souscription côté client (s'abonner, changer de plan)
|   - Rattachements groupe (RH groupe, collaborateurs mutualisés)
|
| Ce qui n'est PAS ici :
|   - Données d'exploitation (I-GR3) — c'est l'établissement
|   - Configuration métier (I-GR4) — c'est l'établissement
|   - Fiche client individuelle (I-GR2) — c'est l'établissement
|   - Room rack, planning ménage, prise de commande (I-GR1)
*/

use App\Http\Controllers\Api\V1\Auth\GroupAuthController;
use App\Http\Controllers\Api\V1\Establishment\BrandController;
use App\Http\Controllers\Api\V1\Establishment\DepartmentController;
use App\Http\Controllers\Api\V1\Establishment\EstablishmentController;
use App\Http\Controllers\Api\V1\Establishment\TerminalController;
use App\Http\Controllers\Api\V1\Group\GroupDashboardController;
use App\Http\Controllers\Api\V1\Group\GroupDirectorController;
use App\Http\Controllers\Api\V1\Group\GuestCorrespondenceController;
use App\Http\Controllers\Api\V1\Group\GroupIdentityController;
use App\Http\Controllers\Api\V1\Group\GroupMemberController;
use App\Http\Controllers\Api\V1\Group\GroupPermissionController;
use App\Http\Controllers\Api\V1\Group\GroupRoleController;
use App\Http\Controllers\Api\V1\Group\GroupTerminalController;
use App\Http\Controllers\Api\V1\Notification\GroupNotificationController;
use App\Http\Controllers\Api\V1\Subscription\SubscriptionController;
use Illuminate\Support\Facades\Route;

// =====================================================================
// Authentification groupe (Responsable de groupe, contrôleur, etc.)
// =====================================================================
Route::prefix('group/auth')->group(function (): void {
    Route::post('login', [GroupAuthController::class, 'login'])
        ->middleware('throttle:login');
    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::post('logout', [GroupAuthController::class, 'logout']);
        Route::get('me', [GroupAuthController::class, 'me']);
    });
});

// =====================================================================
// Identité du groupe
// =====================================================================
Route::middleware(['auth:sanctum', 'group.context'])
    ->prefix('group')
    ->group(function (): void {
        // L'identité juridique du groupe est lue par le rattachement
        // utilisateur-groupe. Un endpoint /group/me renvoie la fiche.
        Route::get('me', [GroupIdentityController::class, 'show']);
        Route::patch('me', [GroupIdentityController::class, 'update']);

        // Tableau de bord groupe (consolidation inter-établissements).
        // GR-É2 — corrigé le 9 août 2026 : vivait auparavant dans le
        // namespace Establishment, sans permission RBAC, avec un
        // paramètre {id} attendu par le contrôleur mais absent de la
        // route (endpoint inatteignable en pratique).
        Route::get('dashboard', [GroupDashboardController::class, 'show'])
            ->middleware('require.permission:group.dashboard.view');

        // Chantier 7 — Module 24, annuaire de correspondance (D-009,
        // D-035). Permissions déjà réservées au catalogue
        // (RoleAndPermissionCatalogSeeder) mais jamais consommées par
        // aucune route avant ce chantier.
        Route::get('directory', [GuestCorrespondenceController::class, 'index'])
            ->middleware('require.permission:group.directory.read');
        Route::post('directory/{id}/validate', [GuestCorrespondenceController::class, 'validateMatch'])
            ->middleware('require.permission:group.directory.validate_match');
        Route::post('directory/{id}/reject', [GuestCorrespondenceController::class, 'reject'])
            ->middleware('require.permission:group.directory.validate_match');
        Route::post('directory/members/{memberId}/split', [GuestCorrespondenceController::class, 'split'])
            ->middleware('require.permission:group.directory.validate_match');

        // Souscription côté client — le groupe agit sur SA souscription.
        // C-1 (9 août) corrigé le 11 août dans le cadre de SA-É1 : la
        // souscription est maintenant rattachée au groupe (D-007, SA-2),
        // et `SubscriptionController::show` résout `X-Group-Id` en
        // priorité (repli sur `X-Establishment-Id` pour les écrans
        // back-office en lecture seule). Plus besoin d'un contrôleur
        // dédié — c'est la même ressource, vue depuis deux portails.
        Route::get('subscription', [SubscriptionController::class, 'show']);
        Route::post('subscription/subscribe', [SubscriptionController::class, 'subscribe']);
        Route::post('subscription/change-plan', [SubscriptionController::class, 'changePlan']);
        Route::post('subscription/suspend', [SubscriptionController::class, 'suspend']);
        Route::post('subscription/reactivate', [SubscriptionController::class, 'reactivate']);
        Route::post('subscription/cancel', [SubscriptionController::class, 'cancel']);

        // Établissements du groupe (CRUD + cycle de vie)
        Route::get('establishments', [EstablishmentController::class, 'index']);
        Route::post('establishments', [EstablishmentController::class, 'store']);
        Route::get('establishments/{id}', [EstablishmentController::class, 'show']);
        Route::patch('establishments/{id}', [EstablishmentController::class, 'update']);
        Route::delete('establishments/{id}', [EstablishmentController::class, 'destroy']);

        // Ajout d'un hôtel au groupe avec provisioning de souscription
        // trial en une opération (Sprint 6B-1.1). La méthode, le
        // FormRequest et l'action existaient depuis longtemps mais
        // n'avaient jamais été branchés à une URL — l'UI appelait un
        // chemin qui n'existait pas (404 en runtime).
        //
        // Note de scope : le contrôleur vit dans le namespace
        // `Api\V1\Establishment` pour des raisons historiques (il
        // manipule la table `establishments`), mais l'endpoint est
        // strictement de niveau groupe : un responsable de groupe crée
        // un nouvel établissement dans le quota de sa souscription. Le
        // middleware `group.context` est donc requis.
        //
        // Référence : ADR-0043 §3.2, chantier 16 Vague 1.
        Route::post('establishments/add-hotel', [EstablishmentController::class, 'addHotel'])
            ->middleware('require.permission:group.establishment.create');

        // Désignation du directeur d'établissement (G4 — D-020).
        // La permission `group.establishment.designate_director` est
        // imposée par middleware (rôle `responsable_groupe` au minimum,
        // cf. ADR-0032). L'action `DesignateDirectorAction`
        // ré-applique côté serveur l'appartenance
        // établissement↔groupe (cf. audit E-3 du 9 août 2026).
        Route::post('establishments/{id}/designate-director', [GroupDirectorController::class, 'designate'])
            ->middleware('require.permission:group.establishment.designate_director');

        // Chantier 7 (23 août 2026, GR-É14bis) — liste + révocation,
        // symétriques à la désignation ci-dessus. Même garde
        // d'appartenance groupe, appliquée dans le contrôleur.
        Route::get('directors', [GroupDirectorController::class, 'index'])
            ->middleware('require.permission:group.establishment.designate_director');
        Route::post('directors/{userRoleId}/revoke', [GroupDirectorController::class, 'revoke'])
            ->middleware('require.permission:group.establishment.revoke_director');

        // Structure physique des établissements (bâtiments, ailes, étages)
        Route::prefix('establishments/{establishmentId}/structure')->group(function (): void {
            Route::get('buildings', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'listBuildings']);
            Route::post('buildings', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'createBuilding']);
            Route::patch('buildings/{id}', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'updateBuilding']);
            Route::delete('buildings/{id}', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'deleteBuilding']);
            Route::get('buildings/{buildingId}/wings', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'listWings']);
            Route::post('buildings/{buildingId}/wings', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'createWing']);
            Route::get('buildings/{buildingId}/floors', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'listFloors']);
            Route::post('buildings/{buildingId}/floors', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'createFloor']);
            Route::get('cartography', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'cartography']);
        });

        // Départements (organisation interne) — visibilité groupe
        Route::get('departments', [DepartmentController::class, 'index']);
        Route::post('departments', [DepartmentController::class, 'store']);
        Route::get('departments/{id}', [DepartmentController::class, 'show']);
        Route::patch('departments/{id}', [DepartmentController::class, 'update']);
        Route::delete('departments/{id}', [DepartmentController::class, 'destroy']);

        // Rattachements utilisateur-groupe (RH groupe, collaborateurs mutualisés)
        Route::get('members', [GroupMemberController::class, 'index']);
        Route::post('members', [GroupMemberController::class, 'attach']);
        Route::delete('members/{userId}', [GroupMemberController::class, 'detach']);

        // Terminaux (visibilité groupe — listage à travers les établissements).
        // `GroupTerminalController::index` agrège et pagine ; les actions
        // de cycle de vie restent sur `TerminalController` (établissement-scopé).
        Route::get('terminals', [GroupTerminalController::class, 'index']);
        Route::post('terminals/register', [TerminalController::class, 'register']);
        Route::post('terminals/{id}/revoke', [TerminalController::class, 'revoke']);
        Route::post('terminals/{id}/decommission', [TerminalController::class, 'decommission']);
    });

// =====================================================================
// Marques — attribut de regroupement du groupe (D-006, GR-8 à GR-11)
// Une marque n'a ni portail, ni rôles, ni données d'exploitation.
// Ses routes sont sous /group/brands et appartiennent au périmètre
// groupe — ni plateforme ni établissement.
// =====================================================================
Route::middleware(['auth:sanctum', 'group.context'])
    ->prefix('group/brands')
    ->group(function (): void {
        Route::get('/', [BrandController::class, 'index']);
        Route::post('/', [BrandController::class, 'store']);
        Route::get('{id}', [BrandController::class, 'show']);
        Route::patch('{id}', [BrandController::class, 'update']);
        Route::delete('{id}', [BrandController::class, 'destroy']);
    });

// =====================================================================
// Note : les modèles publiés (M6 — politiques, modèles de documents)
// seront ajoutés ici au chantier 7. Pour l'instant, la publication/
// adoption reste un TODO documenté dans la fiche M6.
// =====================================================================

// =====================================================================
// RBAC — rôles groupe (catalogue + customs)
// ADR-0032 §2.4 — Le responsable de groupe peut créer des rôles
// custom dans la limite de 50 par groupe.
// =====================================================================
Route::middleware(['auth:sanctum', 'group.context'])
    ->prefix('group')
    ->group(function (): void {
        // Étape 1 fondation rôles (chantier 17, 17 août 2026) :
        // ajout de la matrice de permissions groupe — symétrie avec
        // `/platform/permissions` et `/establishment/permissions`. Le
        // contrôleur `GroupPermissionController` retourne les slugs
        // scopés `group.*` groupés par `ui_group`.
        Route::get('permissions', [GroupPermissionController::class, 'index']);

        Route::get('roles', [GroupRoleController::class, 'index']);
        Route::post('roles', [GroupRoleController::class, 'store']);
        Route::patch('roles/{id}/permissions', [GroupRoleController::class, 'updatePermissions']);
        Route::delete('roles/{id}', [GroupRoleController::class, 'destroy']);
    });

// =====================================================================
// Notifications groupe (ADR-0035) — canal distinct de
// /establishment/notifications (M41). Recensement du processus SA-11
// (validation/refus d'établissement) et futures alertes groupe.
// =====================================================================
Route::middleware(['auth:sanctum', 'group.context'])
    ->prefix('group/notifications')
    ->group(function (): void {
        Route::get('/', [GroupNotificationController::class, 'index']);
        Route::get('unread-count', [GroupNotificationController::class, 'unreadCount']);
        Route::post('{id}/read', [GroupNotificationController::class, 'markAsRead']);
        Route::post('read-all', [GroupNotificationController::class, 'markAllAsRead']);
    });
