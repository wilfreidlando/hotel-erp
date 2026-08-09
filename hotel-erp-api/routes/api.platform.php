<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| API Routes — Plateforme (Super Admin)
|--------------------------------------------------------------------------
|
| Surface /api/v1/platform/* — éditeur de la plateforme SaaS.
| Middleware : auth:sanctum + platform.admin.
|
| Ce qui se gère ici :
|   - Groupes clients (CRUD, validation, suspension)
|   - Plans et souscriptions (catalogue, cycle de vie)
|   - Équipe éditeur (invitation, changement de rôle)
|   - File de validation des établissements
|   - Accès support (octroi, expiration, traçabilité)
|   - KPIs plateforme (agrégés, jamais le détail d'exploitation)
|
| Ce qui n'est PAS ici :
|   - Données d'exploitation d'un établissement (P5, I-SA1)
|   - Gestion courante d'un groupe — c'est le portail groupe
|   - Configuration métier — c'est le portail établissement
*/

use App\Http\Controllers\Api\V1\Auth\PlatformAuthController;
use App\Http\Controllers\Api\V1\Platform\PlatformController;
use App\Http\Controllers\Api\V1\Platform\PlatformRbacController;
use App\Http\Controllers\Api\V1\Platform\PlatformSupportController;
use App\Http\Controllers\Api\V1\Platform\PlatformTeamController;
use App\Http\Controllers\Api\V1\Subscription\PlanController;
use App\Http\Controllers\Api\V1\Subscription\SubscriptionController;
use App\Domain\Establishment\Models\Group;
use Illuminate\Support\Facades\Route;

// =====================================================================
// Authentification plateforme (Super Admin)
// =====================================================================
Route::prefix('platform/auth')->group(function (): void {
    Route::post('login', [PlatformAuthController::class, 'login'])
        ->middleware('throttle:login');
    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::post('logout', [PlatformAuthController::class, 'logout']);
        Route::get('me', [PlatformAuthController::class, 'me']);
    });
});

// =====================================================================
// Groupe client — CRUD plateforme (super_admin only)
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/groups')
    ->group(function (): void {
        Route::get('/', [PlatformController::class, 'groups']);
        // Note : le contrôleur Platform\PlatformController::groups()
        // est l'entrée plateforme. La collection CRUD plateforme est
        // ici pour l'éditeur (création de fiche groupe à blanc pour
        // migration legacy, suspend, archive).
        Route::get('{id}', function (string $id) {
            $group = Group::query()->findOrFail($id);

            return response()->json(['data' => $group]);
        });
        Route::patch('{id}', function (string $id) {
            $group = Group::query()->findOrFail($id);
            $group->update(request()->only(['name', 'legal_name', 'tax_id', 'country_code', 'status']));

            return response()->json(['data' => $group->fresh()]);
        });
    });

// =====================================================================
// Plans & souscriptions — catalogue plateforme
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/plans')
    ->group(function (): void {
        Route::get('/', [PlanController::class, 'index']);
        Route::post('/', [PlanController::class, 'store']);
        Route::get('{id}', [PlanController::class, 'show']);
        Route::patch('{id}', [PlanController::class, 'update']);
        Route::delete('{id}', [PlanController::class, 'destroy']);
    });

Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/subscriptions')
    ->group(function (): void {
        Route::get('/', [PlatformController::class, 'subscriptions']);
        Route::post('{id}/suspend', [PlatformController::class, 'suspendSubscription']);
        Route::post('{id}/reactivate', [PlatformController::class, 'reactivateSubscription']);
    });

// =====================================================================
// KPIs plateforme (agrégés, jamais le détail d'exploitation)
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/kpis')
    ->group(function (): void {
        Route::get('/', [PlatformController::class, 'kpis']);
    });

// =====================================================================
// Équipe éditeur — catalogue fermé (5 rôles exclusifs, A4bis)
// =====================================================================
Route::middleware(['auth:sanctum', 'vendor:super_admin'])
    ->prefix('platform/team')
    ->group(function (): void {
        Route::get('/', [PlatformTeamController::class, 'index']);
        Route::post('/', [PlatformTeamController::class, 'store']);
        Route::match(['put', 'patch'], '{id}', [PlatformTeamController::class, 'update']);
        Route::delete('{id}', [PlatformTeamController::class, 'destroy']);
    });

// =====================================================================
// Console support — accès cross-tenant encadré
// =====================================================================
Route::middleware(['auth:sanctum', 'vendor:super_admin,support,engineering'])
    ->prefix('platform/support')
    ->group(function (): void {
        Route::get('tickets', [PlatformSupportController::class, 'index']);
        Route::get('tickets/{id}', [PlatformSupportController::class, 'show']);
        Route::post('tickets/{id}/messages', [PlatformSupportController::class, 'reply']);
        Route::patch('tickets/{id}/status', [PlatformSupportController::class, 'changeStatus']);
    });

// =====================================================================
// Audit log plateforme (append-only, D-012 SA-22)
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/audit-logs')
    ->group(function (): void {
        // Délégué au contrôleur Identity\AuditLogController existant
        // — la plateforme voit tout, l'établissement est scopé par
        // son header X-Establishment-Id (cf. ADR-0007).
        Route::get('/', [\App\Http\Controllers\Api\V1\Identity\AuditLogController::class, 'index']);
    });

// =====================================================================
// Tenants (établissements) — vue plateforme (cross-tenant, lecture seule)
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/tenants')
    ->group(function (): void {
        Route::get('/', [PlatformController::class, 'tenants']);
    });

// =====================================================================
// Note : la souscription côté client (s'abonner, changer de plan,
// suspendre, réactiver, résilier) est sous /api/v1/group/* — voir
// api.group.php — parce que c'est l'action du groupe, pas de
// l'éditeur. L'éditeur n'agit qu'en cas d'impayé (suspendForPayment).
// =====================================================================

// =====================================================================
// RBAC — matrice des permissions et des rôles plateforme (ADR-0032)
// Le catalogue plateforme est fermé (D-021) — l'éditeur ne peut
// pas créer de rôles plateforme. Seul l'audit et la consultation
// sont ouverts.
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform')
    ->group(function (): void {
        Route::get('permissions', [PlatformRbacController::class, 'permissions']);
        Route::get('roles', [PlatformRbacController::class, 'roles']);
        Route::get('roles/{id}/permissions', [PlatformRbacController::class, 'showRolePermissions']);
        Route::get('vendor-roles', [PlatformRbacController::class, 'vendorRoles']);
    });
