<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Billing\BillingController;
use App\Http\Controllers\Api\V1\Configuration\CurrencyController;
use App\Http\Controllers\Api\V1\Configuration\DocumentTemplateController;
use App\Http\Controllers\Api\V1\Configuration\EmailTemplateController;
use App\Http\Controllers\Api\V1\Configuration\RatePeriodController;
use App\Http\Controllers\Api\V1\Configuration\RoleThresholdController;
use App\Http\Controllers\Api\V1\Configuration\SmsTemplateController;
use App\Http\Controllers\Api\V1\Configuration\TaxController;
use App\Http\Controllers\Api\V1\Configuration\WorkflowController;
use App\Http\Controllers\Api\V1\Establishment\BrandController;
use App\Http\Controllers\Api\V1\Establishment\DepartmentController;
use App\Http\Controllers\Api\V1\Establishment\EstablishmentController;
use App\Http\Controllers\Api\V1\Establishment\GroupController;
use App\Http\Controllers\Api\V1\Establishment\TerminalController;
use App\Http\Controllers\Api\V1\Establishment\UserEstablishmentController;
use App\Http\Controllers\Api\V1\Identity\AuthController;
use App\Http\Controllers\Api\V1\Identity\InvitationController;
use App\Http\Controllers\Api\V1\Identity\RoleController;
use App\Http\Controllers\Api\V1\Identity\SessionController;
use App\Http\Controllers\Api\V1\Identity\UserController;
use App\Http\Controllers\Api\V1\Integration\IntegrationController;
use App\Http\Controllers\Api\V1\Pos\PosController;
use App\Http\Controllers\Api\V1\Rate\RatePlanController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\RoomCategoryController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\Sync\SyncRoomsController;
use App\Http\Controllers\Api\V1\RoomCategoryEquipmentController;
use App\Http\Controllers\Api\V1\RoomCategoryPhotoController;
use App\Http\Controllers\Api\V1\Services\MinibarController;
use App\Http\Controllers\Api\V1\Services\RoomServiceController;
use App\Http\Controllers\Api\V1\Services\SpaController;
use App\Http\Controllers\Api\V1\Inventory\InventoryController;
use App\Http\Controllers\Api\V1\Purchasing\PurchasingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — /api/v1/*
|--------------------------------------------------------------------------
|
| Thin controllers only (max ~30 lines, no business logic). All business
| rules live in app/Domain/<Context>/Actions/. The FormRequest → DTO →
| Action → Resource pattern is mandatory.
|
| The middleware pipeline (auth, scope, throttle) is configured here, NOT
| in the controller. Keep controller bodies ≤ 5 lines.
|
|--------------------------------------------------------------------------
| Statut de ce fichier — 9 août 2026 (audit C-1, E-1, E-2)
|--------------------------------------------------------------------------
|
| Ce fichier est en cours de **vidage progressif**. La séparation des
| trois portails (ADR-0031) est portée par :
|
|   - `routes/api.platform.php`     → /api/v1/platform/*      (éditeur)
|   - `routes/api.group.php`       → /api/v1/group/* + /api/v1/group/brands/*
|                                                       (siège client)
|   - `routes/api.establishment.php` → /api/v1/establishment/*
|                                                       (exploitation)
|
| Ce qu'il reste ici, **à supprimer par étapes** :
|
|   E-3 — routes historiques d'un modèle plateforme unique
|         (`/groups`, `/brands`, `/establishments`, `/departments`,
|         `/user-establishments`). Conservées le temps que les tests
|         Pest soient migrés vers les nouvelles surfaces.
|         → cibles : `/platform/groups`, `/group/brands`,
|           `/group/establishments`, `/group/departments`.
|
|   E-1 — duplication massive des 22 blocs d'exploitation
|         (`/configuration`, `/integrations`, `/room-categories`,
|         `/rooms`, `/sync`, `/reservations`, `/guests`,
|         `/housekeeping-tasks`, `/maintenance-tickets`,
|         `/rate-plans`, `/pos`, `/billing`, `/services`,
|         `/inventory`, `/purchasing`, `/accounting`, `/reviews`,
|         `/complaints`, `/bi`, `/notifications`, `/users`,
|         `/roles`, `/invitations`, `/sessions`, `/audit-logs`).
|         Chaque bloc existe aussi dans `api.establishment.php`
|         sous le préfixe `/establishment/*` — la version
|         établissement est canonique (middleware
|         `ScopeToCurrentEstablishment` posé ; E-2). Conservées ici
|         le temps que les tests Pest soient migrés.
|         → cible : `/establishment/<ressource>`.
|
| La règle d'architecture (C-37) « une fiche module se met à jour
| dans le même lot que le code qu'elle décrit » vaut aussi pour
| les tests : **aucune URL ne sera retirée avant que les tests
| qui s'y appuient n'aient été migrés**. Cf. audit :
| `docs/05-execution/audit-api-routes-duplications-2026-08-09.md`.
|
*/

Route::middleware(['auth:sanctum'])->group(function (): void {
    // ─── Module 1 — Establishment (multi-tenant hierarchy) ──────────────────
    // Groups are global (no tenant middleware). Only platform admins can
    // touch them.
    Route::prefix('groups')->group(function (): void {
        Route::get('/', [GroupController::class, 'index']);
        Route::post('/', [GroupController::class, 'store']);
        Route::get('{id}', [GroupController::class, 'show']);
        Route::patch('{id}', [GroupController::class, 'update']);
        Route::delete('{id}', [GroupController::class, 'destroy']);
    });

    // Le tableau de bord groupe vivait ici, en doublon de
    // /api/v1/group/dashboard (routes/api.group.php), sans middleware
    // group.context ni vérification de permission RBAC — seulement
    // `auth:sanctum` + une re-vérification d'appartenance à la main
    // dans le contrôleur (voir GR-É2, corrigé le 9 août 2026).
    // Retiré : cette surface générique `api.php` n'a plus vocation à
    // porter de route de niveau groupe depuis ADR-0031 (trois portails
    // structurellement séparés). L'unique route vivante est désormais
    // `GET /api/v1/group/dashboard`, dans routes/api.group.php.

    // Brands are group-scoped. Most actions are platform-admin only.
    Route::prefix('brands')->group(function (): void {
        Route::get('/', [BrandController::class, 'index']);
        Route::post('/', [BrandController::class, 'store']);
        Route::get('{id}', [BrandController::class, 'show']);
        Route::patch('{id}', [BrandController::class, 'update']);
        Route::delete('{id}', [BrandController::class, 'destroy']);
    });

    // Establishments — the primary tenant unit. CRUD + terminal
    // enrollment + PowerSync token issuance + terminal revoke.
    Route::prefix('establishments')->group(function (): void {
        Route::get('/', [EstablishmentController::class, 'index']);
        Route::post('/', [EstablishmentController::class, 'store']);
        Route::get('{id}', [EstablishmentController::class, 'show']);
        Route::patch('{id}', [EstablishmentController::class, 'update']);
        Route::delete('{id}', [EstablishmentController::class, 'destroy']);

        // Departments nested under an establishment (alt path)
        Route::get('{establishmentId}/departments', [DepartmentController::class, 'index']);
        Route::post('{establishmentId}/departments', [DepartmentController::class, 'store']);

        // User memberships nested under an establishment (alt path)
        Route::get('{establishmentId}/members', [UserEstablishmentController::class, 'index']);
        Route::post('{establishmentId}/members', [UserEstablishmentController::class, 'attach']);

        // Terminals nested under an establishment
        Route::get('{establishmentId}/terminals', [TerminalController::class, 'index']);
        Route::post('{establishmentId}/terminals', [TerminalController::class, 'register']);

        // Sprint C3 — M1 (Buildings / Wings / Floors).
        // Hierarchical tree used by the cartography view + the room
        // assignment flow (operator picks a floor, the room rack only
        // shows rooms on that floor).
        Route::middleware(['auth:sanctum'])->prefix('{establishmentId}/structure')->group(function (): void {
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
    });

    // Top-level terminals routes (PowerSync + revoke + decommission)
    Route::prefix('terminals')->group(function (): void {
        Route::get('{id}', [TerminalController::class, 'show']);
        Route::post('{id}/revoke', [TerminalController::class, 'revoke']);
        Route::post('{id}/decommission', [TerminalController::class, 'decommission']);
        Route::post('{id}/issue-token', [TerminalController::class, 'issueToken']);
        // Sprint B4 — live terminal state snapshot (today's arrivals,
        // departures, occupancy). Powers the reception + maintenance
        // terminal home screen.
        Route::get('{id}/state', [TerminalController::class, 'state']);
    });

    // Room Rack — lightweight board view
    Route::get('rooms-rack', [RoomController::class, 'rack']);
    Route::get('rooms-cleaning-board', [RoomController::class, 'cleaningBoard']);
    Route::get('rooms-cartography', [RoomController::class, 'cartography']);

    // Module 15 — Housekeeping tasks (planning + tracking)
    Route::prefix('housekeeping-tasks')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'store']);
        Route::post('generate-daily', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'generateDaily']);
        Route::get('{id}', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'show']);
        Route::post('{id}/start', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'start']);
        Route::post('{id}/complete', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'complete']);
        Route::post('{id}/inspect', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'inspect']);
        Route::post('{id}/reject', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'reject']);
        Route::post('{id}/reassign', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'reassign']);
        Route::post('{id}/signal-anomaly', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'signalAnomaly']);
        Route::post('{id}/cancel', [\App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController::class, 'cancel']);
    });

    // Module 16 — Maintenance tickets (full state machine)
    Route::prefix('maintenance-tickets')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Api\V1\Maintenance\MaintenanceTicketController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\V1\Maintenance\MaintenanceTicketController::class, 'store']);
        Route::get('{id}', [\App\Http\Controllers\Api\V1\Maintenance\MaintenanceTicketController::class, 'show']);
        Route::post('{id}/start', [\App\Http\Controllers\Api\V1\Maintenance\MaintenanceTicketController::class, 'start']);
        Route::post('{id}/resolve', [\App\Http\Controllers\Api\V1\Maintenance\MaintenanceTicketController::class, 'resolve']);
        Route::post('{id}/cancel', [\App\Http\Controllers\Api\V1\Maintenance\MaintenanceTicketController::class, 'cancel']);
        Route::post('{id}/close', [\App\Http\Controllers\Api\V1\Maintenance\MaintenanceTicketController::class, 'close']);
    });

    // Module 4 — Administration & Sécurité des accès
    //   /auth/*          public + authenticated
    //   /users           admin / self
    //   /roles           role catalogue (any auth user can read)
    //   /invitations     admin
    //   /sessions        self
    Route::prefix('users')->group(function (): void {
        Route::get('/', [UserController::class, 'index']);
        Route::get('me', [UserController::class, 'me']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('{id}', [UserController::class, 'show']);
        Route::patch('{id}', [UserController::class, 'update']);
        Route::delete('{id}', [UserController::class, 'destroy']);
        Route::post('{id}/password', [UserController::class, 'changePassword']);
        Route::post('{userId}/roles', [RoleController::class, 'assignRole']);
        Route::delete('{userId}/roles/{userRoleId}', [RoleController::class, 'revokeRole']);
    });

    Route::prefix('roles')->group(function (): void {
        Route::get('/', [RoleController::class, 'index']);
        Route::get('{id}', [RoleController::class, 'show']);
    });

    Route::prefix('invitations')->group(function (): void {
        Route::get('/', [InvitationController::class, 'index']);
        Route::post('/', [InvitationController::class, 'store']);
        Route::get('{id}', [InvitationController::class, 'show']);
        Route::delete('{id}', [InvitationController::class, 'destroy']);
    });

    Route::prefix('sessions')->group(function (): void {
        Route::get('/', [SessionController::class, 'index']);
        Route::delete('{id}', [SessionController::class, 'destroy']);
        Route::post('revoke-others', [SessionController::class, 'revokeOthers']);
    });

    // ---- Module 4 -- Audit log viewer (ADR-0007 + ADR-0022) ------------
    // Global append-only table. Platform admins see everything; per-
    // establishment admins are SQL-scoped to their establishment via
    // the X-Establishment-Id header.
    Route::prefix('audit-logs')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Api\V1\Identity\AuditLogController::class, 'index']);
    });
});

// Public auth endpoints — outside the auth:sanctum group.
Route::prefix('auth')->group(function (): void {
    // Self-service tenant provisioning (Sprint 6B-1). Public,
    // throttled aggressively to prevent abuse — the limiter is
    // declared in `App\Providers\RouteServiceProvider` (or the
    // equivalent) under the `signup` key.
    Route::post('signup', [AuthController::class, 'signup'])->middleware('throttle:signup');

    // HOTFIX-CHECKLIST.md#c9 — login, password reset, MFA challenge
    // and invitation acceptance are throttled to prevent brute-force
    // and account enumeration. See AppServiceProvider::configureRateLimiters
    // for the policy (5/min login, 3/h password-reset, 5/min MFA,
    // 10/min invitation-accept).
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('mfa/challenge', [AuthController::class, 'mfaChallenge'])->middleware('throttle:mfa-challenge');
    Route::post('password/request-reset', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:password-reset');
    Route::post('password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset');
    Route::post('invitations/accept', [AuthController::class, 'acceptInvitation'])->middleware('throttle:invitation-accept');
});

// Authenticated sub-routes for /auth/* (refresh/me/logout/mfa).
Route::middleware(['auth:sanctum'])->prefix('auth')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::get('me', [AuthController::class, 'me']);
    Route::post('mfa/enable', [AuthController::class, 'enableMfa']);
    Route::post('mfa/verify-setup', [AuthController::class, 'verifyMfaSetup']);
    Route::delete('mfa', [AuthController::class, 'disableMfa']);
});

Route::get('/health', fn () => response()->json([
    'data' => ['status' => 'ok', 'service' => 'hotel-erp-api'],
    'meta' => [
        'request_id' => request()->headers->get('X-Request-Id', (string) \Illuminate\Support\Str::ulid()),
        'server_time' => now()->toIso8601String(),
    ],
]));

// ─── Module 7 — SaaS subscription (Vol.1 §Module 7) ───────────────
// Plan catalog (super admin only) — public for the listing so the
// onboarding wizard can show the offers.
Route::prefix('subscription')->group(function (): void {
    // Lecture publique — l'assistant d'inscription et la page tarifs
    // affichent le catalogue avant login (P-É1). Écart trouvé à
    // l'audit du 11 août 2026 : les mutations ci-dessous (créer,
    // modifier, supprimer un plan) vivaient dans **le même groupe de
    // routes non protégé**, sans `auth:sanctum` ni garde
    // `platform.admin` au niveau routeur — seule la validation
    // applicative de la FormRequest s'appliquait, aucune défense en
    // profondeur. Le commentaire d'origine (« super admin only »)
    // n'était donc pas appliqué par le routeur.
    Route::get('plans', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'index']);
    Route::get('plans/{id}', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'show']);

    Route::middleware(['auth:sanctum', 'platform.admin'])->group(function (): void {
        Route::post('plans', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'store']);
        Route::patch('plans/{id}', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'update']);
        Route::delete('plans/{id}', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'destroy']);
    });

    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Api\V1\Subscription\SubscriptionController::class, 'show']);
        Route::post('/', [\App\Http\Controllers\Api\V1\Subscription\SubscriptionController::class, 'subscribe']);
        Route::post('change-plan', [\App\Http\Controllers\Api\V1\Subscription\SubscriptionController::class, 'changePlan']);
        Route::post('suspend', [\App\Http\Controllers\Api\V1\Subscription\SubscriptionController::class, 'suspend']);
        Route::post('reactivate', [\App\Http\Controllers\Api\V1\Subscription\SubscriptionController::class, 'reactivate']);
        Route::post('cancel', [\App\Http\Controllers\Api\V1\Subscription\SubscriptionController::class, 'cancel']);
    });
});

// ─── Platform admin console (Vol.1 §Module 7) ───────────────────
// Cross-tenant read + admin actions. **Surface plateforme supprimée
// d'ici** (audit C-1 du 9 août 2026). Toutes ces routes sont
// désormais dans `routes/api.platform.php`, sous le même préfixe et
// le même middleware `auth:sanctum + platform.admin`. Le présent
// fichier ne porte plus aucune route plateforme — la séparation
// (ADR-0031) est explicite : un audit ne cherche plus `platform/*`
// dans deux fichiers.

// Vendor team management — only super_admins can access.
// **Surface plateforme supprimée d'ici** (audit C-1 du 9 août 2026).
// Ces routes sont désormais uniquement dans `routes/api.platform.php`.
// La plateforme ne se gère pas depuis `api.php`.

// Vendor support console — cross-tenant (Sprint 6B-3).
// **Surface plateforme supprimée d'ici** (audit C-1 du 9 août 2026).
// Ces routes sont désormais uniquement dans `routes/api.platform.php`.
// Le support éditeur ne se gère pas depuis `api.php`.

// ─── Module 6 — Configuration & Paramétrage (Vol.1 §Module 6) ─────
// Named, reusable business rules (policies) that other modules
// consume (Module 8 Tarification, Module 9 Réservations, Module 30
// Facturation). Plus document numbering, payment methods,
// languages, public holidays.

use App\Http\Controllers\Api\V1\Rate\PromoCodeController;
use App\Http\Controllers\Api\V1\Rate\YieldRuleController;
