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
use App\Http\Controllers\Api\V1\Platform\PlatformRoleController;
use App\Http\Controllers\Api\V1\Platform\PlatformSubscriptionInvoiceController;
use App\Http\Controllers\Api\V1\Platform\PlatformSupportController;
use App\Http\Controllers\Api\V1\Platform\PlatformTeamController;
use App\Http\Controllers\Api\V1\Platform\PlatformEstablishmentDetailController;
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
// Note (D-047) : l'ancien écran « Enseignes » côté plateforme (lecture
// seule consolidée, SA-É6) a été retiré — aucun usage réel identifié
// pour l'éditeur. La gestion de la Marque reste exclusive à
// /api/v1/group/brands, inchangée.
// =====================================================================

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
// Équipe éditeur — assignation d'un rôle (catalogue ou personnalisé,
// D-046). Chaque action gardée par sa permission granulaire plutôt
// que par un nom de rôle en dur (ADR-0037 §3.3) — seul le rôle
// Super administrateur porte ces quatre permissions aujourd'hui
// (seedées ainsi), donc le comportement observable est inchangé ;
// il devient simplement gouverné par la composition réelle du rôle.
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/team')
    ->group(function (): void {
        Route::get('/', [PlatformTeamController::class, 'index'])
            ->middleware('require.permission:platform.team.list');
        Route::post('/', [PlatformTeamController::class, 'store'])
            ->middleware('require.permission:platform.team.invite');
        Route::match(['put', 'patch'], '{id}', [PlatformTeamController::class, 'update'])
            ->middleware('require.permission:platform.team.update_role');
        Route::delete('{id}', [PlatformTeamController::class, 'destroy'])
            ->middleware('require.permission:platform.team.revoke');
    });

// =====================================================================
// Console support — accès cross-tenant encadré. Migré de
// `vendor:super_admin,support,engineering` (identique sur les 4
// actions) vers une permission par action (ADR-0037 §3.3) : la
// gestion du statut d'un ticket redevient réservée à qui porte
// `platform.support.ticket.change_status` — Support plateforme et
// Super administrateur, pas Ingénierie plateforme (diagnostic
// technique uniquement, cf. permissions.md §4) — corrige un écart
// entre le rôle documenté et la porte d'accès effective.
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/support')
    ->group(function (): void {
        Route::get('tickets', [PlatformSupportController::class, 'index'])
            ->middleware('require.permission:platform.support.ticket.read');
        Route::get('tickets/{id}', [PlatformSupportController::class, 'show'])
            ->middleware('require.permission:platform.support.ticket.read');
        Route::post('tickets/{id}/messages', [PlatformSupportController::class, 'reply'])
            ->middleware('require.permission:platform.support.ticket.reply');
        Route::patch('tickets/{id}/status', [PlatformSupportController::class, 'changeStatus'])
            ->middleware('require.permission:platform.support.ticket.change_status');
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
// Établissements (vue plateforme, cross-tenant, lecture seule)
// =====================================================================
// On garde le préfixe `tenants` pour rester cohérent avec la
// terminologie SaaS éditeur (un "tenant" du SaaS est un
// établissement client — cf. `docs/02-architecture/multi-tenant.md`),
// mais côté code on utilise systématiquement "establishment" pour
// rester aligné sur la nomenclature du domaine.
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/tenants')
    ->group(function (): void {
        Route::get('/', [PlatformController::class, 'tenants']);
        // Fiche détaillée d'un établissement — utilisée par
        // `/platform/tenants/[id]` côté front.
        Route::get('{id}', [PlatformEstablishmentDetailController::class, 'show']);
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

Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/establishments')
    ->group(function (): void {
        // Migré de `vendor:super_admin` vers la permission granulaire
        // (ADR-0037 §3.3) — seul le Super administrateur la porte
        // aujourd'hui (seedée ainsi), comportement inchangé.
        Route::post('{id}/validate', [PlatformEstablishmentValidationController::class, 'validateEstablishment'])
            ->middleware('require.permission:platform.group.create_validation');
        Route::post('{id}/reject', [PlatformEstablishmentValidationController::class, 'reject'])
            ->middleware('require.permission:platform.group.create_validation');
    });

// =====================================================================
// Facturation SaaS — cycle complet (D-046, chantier 15 lot 6).
// La permission (platform.subscription.invoice.{read,manage}) est
// vérifiée dans le contrôleur (assertCan), même pattern que
// PlatformRoleController.
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform/billing')
    ->group(function (): void {
        Route::get('invoices', [PlatformSubscriptionInvoiceController::class, 'index']);
        Route::get('invoices/{id}', [PlatformSubscriptionInvoiceController::class, 'show']);
        Route::get('invoices/{id}/pdf', [PlatformSubscriptionInvoiceController::class, 'downloadPdf']);
        Route::patch('invoices/{id}/status', [PlatformSubscriptionInvoiceController::class, 'changeStatus']);
        Route::post('invoices/{id}/credit-note', [PlatformSubscriptionInvoiceController::class, 'issueCreditNote']);
        Route::post('subscriptions/{id}/generate-invoice', [PlatformSubscriptionInvoiceController::class, 'generateForSubscription']);
    });

// =====================================================================
// Note : la souscription côté client (s'abonner, changer de plan,
// suspendre, réactiver, résilier) est sous /api/v1/group/* — voir
// api.group.php — parce que c'est l'action du groupe, pas de
// l'éditeur. L'éditeur n'agit qu'en cas d'impayé (suspendForPayment).
// =====================================================================

// =====================================================================
// RBAC — matrice des permissions, catalogue des rôles plateforme,
// et composition libre de rôles personnalisés (D-046, ADR-0037).
// Les 5 rôles catalogue (VendorRole) restent système, non
// modifiables ; un rôle personnalisé se crée, se compose (ajout ET
// retrait de permissions platform.*) et se supprime au même titre
// qu'au périmètre groupe/établissement.
// =====================================================================
Route::middleware(['auth:sanctum', 'platform.admin'])
    ->prefix('platform')
    ->group(function (): void {
        Route::get('permissions', [PlatformRbacController::class, 'permissions']);
        Route::get('roles', [PlatformRbacController::class, 'roles']);
        // La permission (platform.role.create/update/delete) est
        // vérifiée dans le contrôleur (assertCan), même pattern que
        // EstablishmentRoleController/GroupRoleController — pas de
        // double vérification par middleware de route.
        Route::post('roles', [PlatformRoleController::class, 'store']);
        Route::get('roles/{id}/permissions', [PlatformRbacController::class, 'showRolePermissions']);
        Route::patch('roles/{id}/permissions', [PlatformRoleController::class, 'updatePermissions']);
        Route::delete('roles/{id}', [PlatformRoleController::class, 'destroy']);
        Route::get('vendor-roles', [PlatformRbacController::class, 'vendorRoles']);
    });
