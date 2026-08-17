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
use App\Http\Controllers\Api\V1\Platform\PlatformEstablishmentValidationController;
use App\Http\Controllers\Api\V1\Platform\PlatformGroupController;
use App\Http\Controllers\Api\V1\Platform\PlatformRbacController;
use App\Http\Controllers\Api\V1\Platform\PlatformSupportController;
use App\Http\Controllers\Api\V1\Platform\PlatformTeamController;
use App\Http\Controllers\Api\V1\Subscription\PlanController;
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
        // Collection — liste agrégée (établissements, MRR, plan
        // primaire). Conservée sur `PlatformController::groups()` car
        // elle mutualise la requête d'agrégation avec le tableau de
        // bord SaaS.
        Route::get('/', [PlatformController::class, 'groups']);

        // Fiche détaillée + édition — extraites du closure inline
        // (audit E-1 du 9 août 2026) vers `PlatformGroupController`.
        // L'action `UpdatePlatformGroupAction` valide les 5 champs
        // autorisés (`name`, `legal_name`, `tax_id`, `country_code`,
        // `status`) — `status` est réservé à l'éditeur (cf. ADR-0031
        // §portails structurellement séparés).
        Route::get('{id}', [PlatformGroupController::class, 'show']);
        Route::patch('{id}', [PlatformGroupController::class, 'update']);
    });

// =====================================================================
// Enseignes — vue plateforme (SA-É6), cross-groupe, lecture seule.
// La gestion (créer/modifier/archiver) reste exclusive à
// /api/v1/group/brands — jamais dupliquée ici.
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/brands')
    ->group(function (): void {
        Route::get('/', [PlatformController::class, 'brands']);
    });

// =====================================================================
// Plans & souscriptions — catalogue plateforme
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/plans')
    ->group(function (): void {
        Route::get('/', [PlanController::class, 'adminIndex']);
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
// File de validation des établissements (SA-10, SA-11)
// Tout établissement au-delà du premier d'un groupe naît en attente.
// La liste est ouverte à toute l'équipe plateforme ; la décision
// (valider/refuser) est réservée au Super administrateur (SA-11).
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/establishments')
    ->group(function (): void {
        Route::get('pending-validation', [PlatformEstablishmentValidationController::class, 'index']);
    });

Route::middleware(['auth:sanctum', 'vendor:super_admin'])
    ->prefix('platform/establishments')
    ->group(function (): void {
        Route::post('{id}/validate', [PlatformEstablishmentValidationController::class, 'validateEstablishment']);
        Route::post('{id}/reject', [PlatformEstablishmentValidationController::class, 'reject']);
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
