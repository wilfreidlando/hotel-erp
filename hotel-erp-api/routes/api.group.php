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
use App\Http\Controllers\Api\V1\Establishment\UserEstablishmentController;
use App\Http\Controllers\Api\V1\Group\GroupDashboardController;
use App\Http\Controllers\Api\V1\Group\GroupMemberController;
use App\Http\Controllers\Api\V1\Group\GroupRoleController;
use App\Http\Controllers\Api\V1\Subscription\SubscriptionController;
use App\Domain\Establishment\Models\Group;
use Illuminate\Http\Request;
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
        Route::get('me', function () {
            /** @var \App\Domain\Identity\Models\User $user */
            $user = request()->user();
            $groupId = $user->groupContextId();
            $group = Group::query()->findOrFail($groupId);

            return response()->json(['data' => $group]);
        });
        Route::patch('me', function () {
            /** @var \App\Domain\Identity\Models\User $user */
            $user = request()->user();
            $group = Group::query()->findOrFail($user->groupContextId());
            $group->update(request()->only([
                'name', 'legal_name', 'tax_id', 'country_code',
            ]));

            return response()->json(['data' => $group->fresh()]);
        });

        // Tableau de bord groupe (consolidation inter-établissements).
        // GR-É2 — corrigé le 9 août 2026 : vivait auparavant dans le
        // namespace Establishment, sans permission RBAC, avec un
        // paramètre {id} attendu par le contrôleur mais absent de la
        // route (endpoint inatteignable en pratique).
        Route::get('dashboard', [GroupDashboardController::class, 'show'])
            ->middleware('require.permission:group.dashboard.view');

        // Souscription côté client — le groupe agit sur SA souscription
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

        // Désignation du directeur d'établissement (G4 — D-020 :
        // le responsable de groupe désigne le directeur, et lui seul)
        // Cette opération écrit dans `user_roles` avec role_slug = 'director'
        // et établissement = l'établissement cible.
        Route::post('establishments/{id}/designate-director', function (
            Request $request,
            string $id,
        ) {
            $payload = $request->validate([
                'email' => 'required|email',
            ]);
            $groupId = $request->attributes->get('current_group_id');
            $establishment = \App\Domain\Establishment\Models\Establishment::query()
                ->where('id', $id)
                ->where('group_id', $groupId)
                ->firstOrFail();
            $user = \App\Domain\Identity\Models\User::query()
                ->where('email', $payload['email'])
                ->firstOrFail();

            // Crée le role 'director' chez cet établissement.
            $role = \App\Domain\Identity\Models\Role::query()
                ->where('slug', 'director')
                ->firstOrFail();

            $pivot = \App\Domain\Identity\Models\UserRole::query()
                ->where('user_id', $user->id)
                ->where('role_id', $role->id)
                ->where('establishment_id', $establishment->id)
                ->first();
            if ($pivot) {
                $pivot->update(['revoked_at' => null, 'revoked_by' => null, 'granted_at' => now()]);
            } else {
                $pivot = \App\Domain\Identity\Models\UserRole::create([
                    'user_id' => $user->id,
                    'role_id' => $role->id,
                    'establishment_id' => $establishment->id,
                    'granted_at' => now(),
                    'granted_by' => $request->user()?->id,
                ]);
            }

            return response()->json(['data' => $pivot->fresh()], 201);
        });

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

        // Terminaux (visibilité groupe — listage à travers les établissements)
        // Le contrôleur TerminalController::index est établissement-scopé ;
        // pour la vue groupe, on agrège les terminaux des établissements du groupe.
        Route::get('terminals', function (Request $request) {
            $groupId = $request->attributes->get('current_group_id');
            if (! $groupId) {
                return response()->json(['data' => null, 'errors' => [['code' => 'GROUP_CONTEXT_MISSING']]], 403);
            }
            $establishmentIds = \App\Domain\Establishment\Models\Establishment::query()
                ->where('group_id', $groupId)
                ->pluck('id');
            $terminals = \App\Domain\Establishment\Models\Terminal::query()
                ->whereIn('establishment_id', $establishmentIds)
                ->get();

            return response()->json(['data' => $terminals]);
        });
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
        Route::get('roles', [GroupRoleController::class, 'index']);
        Route::post('roles', [GroupRoleController::class, 'store']);
        Route::patch('roles/{id}/permissions', [GroupRoleController::class, 'updatePermissions']);
        Route::delete('roles/{id}', [GroupRoleController::class, 'destroy']);
    });
