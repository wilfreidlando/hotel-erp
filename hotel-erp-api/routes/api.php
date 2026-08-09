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

    // Departments top-level (full CRUD)
    Route::prefix('departments')->group(function (): void {
        Route::get('/', [DepartmentController::class, 'index']);
        Route::post('/', [DepartmentController::class, 'store']);
        Route::get('{id}', [DepartmentController::class, 'show']);
        Route::patch('{id}', [DepartmentController::class, 'update']);
        Route::delete('{id}', [DepartmentController::class, 'destroy']);
    });

    // User<->Establishment pivot top-level (detach endpoint)
    Route::prefix('user-establishments')->group(function (): void {
        Route::get('/', [UserEstablishmentController::class, 'index']);
        Route::post('/', [UserEstablishmentController::class, 'attach']);
        Route::delete('{userId}/{establishmentId}', [UserEstablishmentController::class, 'detach']);
    });

    // Module 6 — Configuration & Paramétrage avancés
    Route::prefix('configuration')->group(function (): void {
        // Taxes
        Route::get('taxes', [TaxController::class, 'index']);
        Route::post('taxes', [TaxController::class, 'store']);
        Route::get('taxes/{id}', [TaxController::class, 'show']);
        Route::patch('taxes/{id}', [TaxController::class, 'update']);
        Route::delete('taxes/{id}', [TaxController::class, 'destroy']);

        // Currencies
        Route::get('currencies', [CurrencyController::class, 'index']);
        Route::post('currencies', [CurrencyController::class, 'store']);
        Route::get('currencies/{id}', [CurrencyController::class, 'show']);
        Route::patch('currencies/{id}', [CurrencyController::class, 'update']);
        Route::delete('currencies/{id}', [CurrencyController::class, 'destroy']);

        // Rate periods (saisons)
        Route::get('rate-periods', [RatePeriodController::class, 'index']);
        Route::post('rate-periods', [RatePeriodController::class, 'store']);
        Route::get('rate-periods/{id}', [RatePeriodController::class, 'show']);
        Route::patch('rate-periods/{id}', [RatePeriodController::class, 'update']);
        Route::delete('rate-periods/{id}', [RatePeriodController::class, 'destroy']);

        // Document templates
        Route::get('document-templates', [DocumentTemplateController::class, 'index']);
        Route::post('document-templates', [DocumentTemplateController::class, 'store']);
        Route::get('document-templates/{id}', [DocumentTemplateController::class, 'show']);
        Route::patch('document-templates/{id}', [DocumentTemplateController::class, 'update']);
        Route::delete('document-templates/{id}', [DocumentTemplateController::class, 'destroy']);

        // Email templates
        Route::get('email-templates', [EmailTemplateController::class, 'index']);
        Route::post('email-templates', [EmailTemplateController::class, 'store']);
        Route::get('email-templates/{id}', [EmailTemplateController::class, 'show']);
        Route::patch('email-templates/{id}', [EmailTemplateController::class, 'update']);
        Route::delete('email-templates/{id}', [EmailTemplateController::class, 'destroy']);

        // SMS templates
        Route::get('sms-templates', [SmsTemplateController::class, 'index']);
        Route::post('sms-templates', [SmsTemplateController::class, 'store']);
        Route::get('sms-templates/{id}', [SmsTemplateController::class, 'show']);
        Route::patch('sms-templates/{id}', [SmsTemplateController::class, 'update']);
        Route::delete('sms-templates/{id}', [SmsTemplateController::class, 'destroy']);

        // Workflow definitions
        Route::get('workflows', [WorkflowController::class, 'index']);
        Route::post('workflows', [WorkflowController::class, 'store']);
        Route::get('workflows/{id}', [WorkflowController::class, 'show']);
        Route::patch('workflows/{id}', [WorkflowController::class, 'update']);
        Route::delete('workflows/{id}', [WorkflowController::class, 'destroy']);
        Route::post('workflows/{id}/evaluate', [WorkflowController::class, 'evaluate']);

        // Role thresholds
        Route::get('role-thresholds', [RoleThresholdController::class, 'index']);
        Route::post('role-thresholds', [RoleThresholdController::class, 'store']);
        Route::get('role-thresholds/{id}', [RoleThresholdController::class, 'show']);
        Route::patch('role-thresholds/{id}', [RoleThresholdController::class, 'update']);
        Route::delete('role-thresholds/{id}', [RoleThresholdController::class, 'destroy']);
    });

    // Module 5 — Integrations
    Route::prefix('integrations')->group(function (): void {
        Route::get('/', [IntegrationController::class, 'index']);
        Route::post('/', [IntegrationController::class, 'store']);
        Route::get('{id}', [IntegrationController::class, 'show']);
        Route::patch('{id}', [IntegrationController::class, 'update']);
        Route::delete('{id}', [IntegrationController::class, 'destroy']);
        Route::post('{id}/test', [IntegrationController::class, 'test']);
        Route::get('{id}/incidents', [IntegrationController::class, 'incidents']);
        Route::get('{id}/health', [IntegrationController::class, 'health']);
        Route::put('{id}/credentials/{key_name}', [IntegrationController::class, 'setCredential']);
        Route::delete('{id}/credentials/{key_name}', [IntegrationController::class, 'deleteCredential']);
        Route::get('{id}/webhooks', [IntegrationController::class, 'listWebhooks']);
        Route::post('{id}/webhooks', [IntegrationController::class, 'createWebhook']);
        Route::delete('{id}/webhooks/{webhook_id}', [IntegrationController::class, 'deleteWebhook']);
    });

    // Module 3 — Room Categories
    Route::prefix('room-categories')->group(function (): void {
        Route::get('/', [RoomCategoryController::class, 'index']);
        Route::post('/', [RoomCategoryController::class, 'store']);
        Route::get('{id}', [RoomCategoryController::class, 'show']);
        Route::patch('{id}', [RoomCategoryController::class, 'update']);
        Route::delete('{id}', [RoomCategoryController::class, 'destroy']);
        Route::post('change-room', [RoomCategoryController::class, 'changeRoomCategory']);
        Route::get('{id}/upgrade-rules', [RoomCategoryController::class, 'listUpgradeRules']);
        Route::post('{id}/upgrade-rules', [RoomCategoryController::class, 'createUpgradeRule']);

        // Equipment management
        Route::get('{categoryId}/equipment', [RoomCategoryEquipmentController::class, 'index']);
        Route::post('{categoryId}/equipment', [RoomCategoryEquipmentController::class, 'sync']);

        // Photo management
        Route::post('{categoryId}/photos', [RoomCategoryPhotoController::class, 'store']);
        Route::delete('{categoryId}/photos/{photoId}', [RoomCategoryPhotoController::class, 'destroy']);
        Route::put('{categoryId}/photos/reorder', [RoomCategoryPhotoController::class, 'reorder']);
    });

    // Module 2 — Room Management
    Route::prefix('rooms')->group(function (): void {
        Route::get('/', [RoomController::class, 'index']);
        Route::post('/', [RoomController::class, 'store']);
        Route::get('{id}', [RoomController::class, 'show']);
        Route::patch('{id}', [RoomController::class, 'update']);
        Route::delete('{id}', [RoomController::class, 'destroy']);

        // Status management
        Route::post('{id}/status', [RoomController::class, 'changeStatus']);
        Route::post('{id}/block', [RoomController::class, 'block']);
        Route::post('{id}/unblock', [RoomController::class, 'unblock']);

        // History
        Route::get('{id}/history', [RoomController::class, 'history']);

        // Assignment (Vol.1 §Module 2 rule: Sale/Maintenance cannot be assigned)
        Route::post('{id}/assign', [RoomController::class, 'assign']);

        // Housekeeping (Vol.1 §Module 15)
        Route::post('{id}/housekeeping/done', [RoomController::class, 'markHousekeepingDone']);
    });

    // Room Rack — lightweight board view
    Route::get('rooms-rack', [RoomController::class, 'rack']);
    Route::get('rooms-cleaning-board', [RoomController::class, 'cleaningBoard']);
    Route::get('rooms-cartography', [RoomController::class, 'cartography']);

    // Offline sync (PowerSync / idempotent upsert)
    Route::prefix('sync')->group(function (): void {
        // PowerSync JWT issuance — the web app calls this on init
        // to get a short-lived token scoped to the current tenant.
        Route::post('token', [\App\Http\Controllers\Api\V1\Sync\IssuePowerSyncTokenController::class, 'issue']);

        // Bulk room sync (existing endpoint — kept for back-compat).
        Route::post('rooms', [SyncRoomsController::class, 'upsert']);

        // Bulk reservation sync (PowerSync / idempotent upsert).
        Route::post('reservations', [\App\Http\Controllers\Api\V1\Sync\SyncReservationsController::class, 'upsert']);
    });

    // Module 9 — Reservations (Vol.1 §Module 9)
    Route::prefix('reservations')->group(function (): void {
        Route::get('/', [ReservationController::class, 'index']);
        Route::post('/', [ReservationController::class, 'store']);
        Route::get('availability', [ReservationController::class, 'availability']);
        Route::post('quote', [ReservationController::class, 'quote']);
        Route::get('by-reference/{reference}', [ReservationController::class, 'showByReference']);
        Route::get('{id}', [ReservationController::class, 'show']);
        Route::patch('{id}', [ReservationController::class, 'update']);
        Route::post('{id}/confirm', [ReservationController::class, 'confirm']);
        Route::post('{id}/cancel', [ReservationController::class, 'cancel']);
        Route::post('{id}/no-show', [ReservationController::class, 'markNoShow']);
        Route::post('{id}/extend', [ReservationController::class, 'extend']);
        Route::post('{id}/transfer', [ReservationController::class, 'transfer']);
        Route::post('{id}/guarantee', [ReservationController::class, 'takeGuarantee']);
        Route::get('{id}/audit', [ReservationController::class, 'audit']);

        // Sprint B1 — HOTFIX-CHECKLIST.md#c1. Check-in opens a folio
        // + assigns the room + transitions to CHECKED_IN.
        // Check-out closes the folio (balance must be 0) + marks the
        // room VACANT_DIRTY + transitions to CHECKED_OUT.
        Route::post('{id}/check-in', [\App\Http\Controllers\Api\V1\Reservation\CheckInOutController::class, 'checkIn']);
        Route::post('{id}/check-out', [\App\Http\Controllers\Api\V1\Reservation\CheckInOutController::class, 'checkOut']);
    });

    // Module 24 — Guests (dedupe search; full CDP coming in a later phase)
    Route::prefix('guests')->group(function (): void {
        Route::get('search', [\App\Http\Controllers\Api\V1\Guest\GuestController::class, 'search']);
    });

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

    // Module 8 — Tarification (Vol.1 §Module 8)
    // Rate plans are the commercial pricing strategies an
    // establishment sells. They are tenant-scoped: a plan
    // created in establishment A is invisible to establishment
    // B. The endpoints live under auth:sanctum; the
    // ScopeToCurrentEstablishment middleware (set on the
    // maintenance-tickets / identity routes) populates the
    // TenancyContext used by RatePlan's global scope.
    Route::prefix('rate-plans')->group(function (): void {
        Route::get('/', [RatePlanController::class, 'index']);
        Route::post('/', [RatePlanController::class, 'store']);
        Route::get('{id}', [RatePlanController::class, 'show']);
        Route::match(['put', 'patch'], '{id}', [RatePlanController::class, 'update']);
        Route::delete('{id}', [RatePlanController::class, 'destroy']);

        // Room categories attached to the plan (sync semantics)
        Route::put('{id}/room-categories', [RatePlanController::class, 'attachRoomCategories']);

        // Daily-rate overrides
        Route::post('{id}/daily-rates', [RatePlanController::class, 'setDailyRate']);

        // Pricing-engine quote
        Route::get('{id}/calculate', [RatePlanController::class, 'calculate']);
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


// ??? Module 19 ? POS (Restaurant / Bar) ? multivente-first ???????????
Route::middleware(['auth:sanctum'])->prefix('pos')->group(function (): void {
    Route::get('tables', [PosController::class, 'listTables']);
    Route::post('tables', [PosController::class, 'createTable']);
    Route::patch('tables/{id}', [PosController::class, 'updateTable']);

    Route::get('items', [PosController::class, 'listItems']);
    Route::post('items', [PosController::class, 'createItem']);
    Route::patch('items/{id}', [PosController::class, 'updateItem']);

    Route::post('sales', [PosController::class, 'openSale']);
    Route::get('sales', [PosController::class, 'listSales']);
    Route::get('sales/{id}', [PosController::class, 'getSale']);
    Route::post('sales/{id}/lines', [PosController::class, 'addLine']);
    Route::post('sales/{id}/lines/{lineId}/send-to-kitchen', [PosController::class, 'sendLineToKitchen']);
    Route::post('sales/{id}/lines/{lineId}/void', [PosController::class, 'voidLine']);
    // Sprint A3 — HOTFIX-CHECKLIST.md#c3.3. Marks a `ready` line
    // directly as `served` (complement to `bumpKitchenLine`).
    Route::post('sales/{id}/lines/{lineId}/serve', [PosController::class, 'markLineServed']);
    Route::post('sales/{id}/adjustments', [PosController::class, 'applyAdjustment']);
    Route::post('sales/{id}/settle', [PosController::class, 'settle']);
    Route::post('sales/{id}/transfer-to-folio', [PosController::class, 'transferToFolio']);
    Route::post('sales/{id}/cancel', [PosController::class, 'cancel']);

    // Split-bill / transfer-table / merge — PR8 enhancements
    Route::post('sales/{id}/split', [PosController::class, 'splitSale']);
    Route::post('sales/{id}/transfer-table', [PosController::class, 'transferTable']);
    Route::post('sales/{targetSaleId}/merge/{pivotSaleId}', [PosController::class, 'mergeSales']);

    // KDS (Kitchen Display System)
    Route::get('kitchen/tickets', [PosController::class, 'listKitchenTickets']);
    Route::post('kitchen/tickets/{lineId}/bump', [PosController::class, 'bumpKitchenLine']);

    // Cash session (Z/X report)
    Route::get('cash-session/current', [PosController::class, 'currentCashSession']);
    Route::post('cash-session/open', [PosController::class, 'openCashSession']);
    Route::post('cash-session/{id}/close', [PosController::class, 'closeCashSession']);
    Route::get('cash-session/{id}/z-report', [PosController::class, 'zReport']);
});

// ??? Module 30 ? Facturation + Module 31 ? Caisse ??????????????????
Route::middleware(['auth:sanctum'])->prefix('billing')->group(function (): void {
    Route::get('invoices', [BillingController::class, 'listInvoices']);
    Route::get('invoices/{id}', [BillingController::class, 'getInvoice']);
    // Sprint B3 — PDF download (Browsershot-rendered).
    Route::get('invoices/{id}/pdf', [BillingController::class, 'downloadPdf']);
    Route::post('invoices/{id}/issue', [BillingController::class, 'issueInvoice']);
    // Sprint B3 — split-billing + folio summary.
    Route::get('folios/{id}/split', [BillingController::class, 'splitFolio']);
    Route::get('folios/{id}/summary', [BillingController::class, 'folioSummary']);
    Route::get('payments', [BillingController::class, 'listPayments']);
    Route::post('payments', [BillingController::class, 'recordPayment']);
    Route::post('payments/{id}/refund', [BillingController::class, 'refundPayment']);

    Route::post('invoices/{id}/credit-notes', [BillingController::class, 'createCreditNote']);

    Route::get('receivables', [BillingController::class, 'listReceivables']);
    Route::post('receivables/{id}/remind', [BillingController::class, 'sendReminder']);
    Route::post('receivables/{id}/write-off', [BillingController::class, 'writeOff']);

    Route::get('city-ledger', [BillingController::class, 'listCityLedger']);
    Route::post('city-ledger', [BillingController::class, 'createCityLedger']);
    Route::patch('city-ledger/{id}', [BillingController::class, 'updateCityLedger']);

    Route::get('cash-sessions/current', [BillingController::class, 'currentCashSession']);
    Route::post('cash-sessions', [BillingController::class, 'openCashSession']);
    Route::post('cash-sessions/{id}/close', [BillingController::class, 'closeCashSession']);
});

// ??? Modules 17/18/20 ? Services (Room Service, Minibar, ?) ???????
Route::middleware(['auth:sanctum'])->prefix('services')->group(function (): void {
    Route::get('room-service/items', [RoomServiceController::class, 'listItems']);
    Route::get('room-service/orders', [RoomServiceController::class, 'listOrders']);
    Route::post('room-service/orders', [RoomServiceController::class, 'createOrder']);

    Route::get('minibar/inventory', [MinibarController::class, 'listInventory']);
    Route::get('minibar/consumptions', [MinibarController::class, 'listConsumptions']);
    Route::post('minibar/consumptions', [MinibarController::class, 'declareConsumption']);

    Route::get('spa/resources', [SpaController::class, 'listResources']);
    Route::get('spa/practitioners', [SpaController::class, 'listPractitioners']);
    Route::get('spa/services', [SpaController::class, 'listServices']);
    Route::get('spa/bookings', [SpaController::class, 'listBookings']);
    Route::post('spa/bookings', [SpaController::class, 'createBooking']);
});

// === Module 34 — Inventory (Stocks) =====================================
Route::middleware(['auth:sanctum'])->prefix('inventory')->group(function (): void {
    // Warehouses
    Route::get('warehouses', [InventoryController::class, 'listWarehouses']);
    Route::post('warehouses', [InventoryController::class, 'createWarehouse']);
    Route::get('warehouses/{id}', [InventoryController::class, 'showWarehouse']);
    Route::patch('warehouses/{id}', [InventoryController::class, 'updateWarehouse']);

    // Items
    Route::get('items', [InventoryController::class, 'listItems']);
    Route::post('items', [InventoryController::class, 'createItem']);
    Route::get('items-needing-reorder', [InventoryController::class, 'itemsNeedingReorder']);
    Route::get('items/{id}', [InventoryController::class, 'showItem']);
    Route::patch('items/{id}', [InventoryController::class, 'updateItem']);
    Route::get('items/{id}/levels', [InventoryController::class, 'itemLevels']);
    Route::get('items/{id}/movements', [InventoryController::class, 'itemMovements']);

    // Movements
    Route::post('movements', [InventoryController::class, 'recordMovement']);

    // Transfers
    Route::get('transfers', [InventoryController::class, 'listTransfers']);
    Route::post('transfers', [InventoryController::class, 'createTransfer']);
    Route::get('transfers/{id}', [InventoryController::class, 'showTransfer']);

    // Inventory counts
    Route::get('inventory-counts', [InventoryController::class, 'listInventoryCounts']);
    Route::post('inventory-counts', [InventoryController::class, 'createInventoryCount']);
    Route::get('inventory-counts/{id}', [InventoryController::class, 'showInventoryCount']);
    Route::post('inventory-counts/{id}/lines', [InventoryController::class, 'saveInventoryCountLines']);
    Route::post('inventory-counts/{id}/validate', [InventoryController::class, 'validateInventoryCount']);
    Route::post('inventory-counts/{id}/cancel', [InventoryController::class, 'cancelInventoryCount']);

    // Dashboard
    Route::get('valuation', [InventoryController::class, 'valuation']);
    Route::get('dashboard', [InventoryController::class, 'dashboard']);
});

// === Module 33 — Purchasing (Achats) ====================================
Route::middleware(['auth:sanctum'])->prefix('purchasing')->group(function (): void {
    // Suppliers
    Route::get('suppliers', [PurchasingController::class, 'listSuppliers']);
    Route::post('suppliers', [PurchasingController::class, 'createSupplier']);
    Route::get('suppliers/{id}', [PurchasingController::class, 'showSupplier']);
    Route::patch('suppliers/{id}', [PurchasingController::class, 'updateSupplier']);

    // Purchase requests
    Route::get('purchase-requests', [PurchasingController::class, 'listPurchaseRequests']);
    Route::post('purchase-requests', [PurchasingController::class, 'createPurchaseRequest']);
    Route::get('purchase-requests/{id}', [PurchasingController::class, 'showPurchaseRequest']);
    Route::post('purchase-requests/{id}/submit', [PurchasingController::class, 'submitPurchaseRequest']);
    Route::post('purchase-requests/{id}/approve', [PurchasingController::class, 'approvePurchaseRequest']);
    Route::post('purchase-requests/{id}/reject', [PurchasingController::class, 'rejectPurchaseRequest']);
    Route::post('purchase-requests/{id}/convert-to-po', [PurchasingController::class, 'convertToPo']);

    // Purchase orders
    Route::get('purchase-orders', [PurchasingController::class, 'listPurchaseOrders']);
    Route::post('purchase-orders', [PurchasingController::class, 'createPurchaseOrder']);
    Route::get('purchase-orders/{id}', [PurchasingController::class, 'showPurchaseOrder']);
    Route::post('purchase-orders/{id}/approve', [PurchasingController::class, 'approvePurchaseOrder']);
    Route::post('purchase-orders/{id}/send', [PurchasingController::class, 'sendPurchaseOrder']);
    Route::post('purchase-orders/{id}/cancel', [PurchasingController::class, 'cancelPurchaseOrder']);

    // Sprint C5 — M25 (Preferences) + M26 (Loyalty).
    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::get('guests/{id}/preferences', [\App\Http\Controllers\Api\V1\Guest\GuestPreferenceAndLoyaltyController::class, 'listPreferences']);
        Route::post('guests/{id}/preferences', [\App\Http\Controllers\Api\V1\Guest\GuestPreferenceAndLoyaltyController::class, 'upsertPreference']);
        Route::delete('guests/{id}/preferences/{key}', [\App\Http\Controllers\Api\V1\Guest\GuestPreferenceAndLoyaltyController::class, 'deletePreference']);
        Route::get('guests/{id}/loyalty', [\App\Http\Controllers\Api\V1\Guest\GuestPreferenceAndLoyaltyController::class, 'loyaltyProfile']);
        Route::post('loyalty/redeem', [\App\Http\Controllers\Api\V1\Guest\GuestPreferenceAndLoyaltyController::class, 'redeem']);
        Route::get('loyalty/tiers', [\App\Http\Controllers\Api\V1\Guest\GuestPreferenceAndLoyaltyController::class, 'tiers']);
    });

    // Goods receipts
    Route::get('goods-receipts', [PurchasingController::class, 'listGoodsReceipts']);
    Route::post('goods-receipts', [PurchasingController::class, 'createGoodsReceipt']);
    Route::get('goods-receipts/{id}', [PurchasingController::class, 'showGoodsReceipt']);
    Route::post('goods-receipts/{id}/validate', [PurchasingController::class, 'validateGoodsReceipt']);

    // Supplier invoices
    Route::get('supplier-invoices', [PurchasingController::class, 'listSupplierInvoices']);
    Route::post('supplier-invoices', [PurchasingController::class, 'createSupplierInvoice']);
    Route::get('supplier-invoices/{id}', [PurchasingController::class, 'showSupplierInvoice']);
    Route::post('supplier-invoices/{id}/three-way-match', [PurchasingController::class, 'threeWayMatch']);
    Route::post('supplier-invoices/{id}/approve', [PurchasingController::class, 'approveSupplierInvoice']);
    Route::post('supplier-invoices/{id}/dispute', [PurchasingController::class, 'disputeSupplierInvoice']);
    Route::post('supplier-invoices/{id}/pay', [PurchasingController::class, 'paySupplierInvoice']);

    // Dashboard
    Route::get('dashboard', [PurchasingController::class, 'dashboard']);
});

// ??? Module 24 ? CRM / CDP (Guests) ?????????????????????????????
Route::middleware(['auth:sanctum'])->prefix('guests')->group(function (): void {
    Route::get('search', [\App\Http\Controllers\Api\V1\Guest\GuestController::class, 'search']);
    Route::get('{id}', [\App\Http\Controllers\Api\V1\Guest\GuestController::class, 'show']);
    Route::post('/', [\App\Http\Controllers\Api\V1\Guest\GuestController::class, 'create']);
    Route::post('{id}/blacklist', [\App\Http\Controllers\Api\V1\Guest\GuestController::class, 'blacklist']);
    Route::post('{id}/lift-blacklist', [\App\Http\Controllers\Api\V1\Guest\GuestController::class, 'liftBlacklist']);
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
    Route::get('plans', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'index']);
    Route::get('plans/{id}', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'show']);
    Route::post('plans', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'store']);
    Route::patch('plans/{id}', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'update']);
    Route::delete('plans/{id}', [\App\Http\Controllers\Api\V1\Subscription\PlanController::class, 'destroy']);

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

    // Customer support — owner-facing (Sprint 6B-3).
Route::middleware(['auth:sanctum'])->prefix('support')->group(function (): void {
    Route::get('tickets', [\App\Http\Controllers\Api\V1\Support\SupportTicketController::class, 'index']);
    Route::post('tickets', [\App\Http\Controllers\Api\V1\Support\SupportTicketController::class, 'store']);
    Route::get('tickets/{id}', [\App\Http\Controllers\Api\V1\Support\SupportTicketController::class, 'show']);
    Route::post('tickets/{id}/messages', [\App\Http\Controllers\Api\V1\Support\SupportTicketController::class, 'reply']);
});

    // Sprint C4 — M32 (Comptabilité).
Route::middleware(['auth:sanctum'])->prefix('accounting')->group(function (): void {
    Route::get('chart-of-accounts', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'chartOfAccounts']);
    Route::get('general-ledger', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'generalLedger']);
    Route::get('trial-balance', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'trialBalance']);
    Route::get('journal/{id}', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'showJournal']);
    Route::post('entries', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'postEntry']);
    Route::post('lettrage/{accountCode}', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'lettrage']);
    Route::get('export/fec', [\App\Http\Controllers\Api\V1\Accounting\AccountingController::class, 'exportFec']);
});

// Sprint C6 — M27 Réputation.
Route::middleware(['auth:sanctum'])->prefix('reviews')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\Api\V1\Reputation\ReviewController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\V1\Reputation\ReviewController::class, 'store']);
    Route::get('aggregate', [\App\Http\Controllers\Api\V1\Reputation\ReviewController::class, 'aggregate']);
    Route::post('{id}/respond', [\App\Http\Controllers\Api\V1\Reputation\ReviewController::class, 'respond']);
});

// Sprint C6 — M28 Réclamations.
Route::middleware(['auth:sanctum'])->prefix('complaints')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\Api\V1\Complaint\ComplaintController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\V1\Complaint\ComplaintController::class, 'store']);
    Route::patch('{id}/status', [\App\Http\Controllers\Api\V1\Complaint\ComplaintController::class, 'transition']);
    Route::post('{id}/assign', [\App\Http\Controllers\Api\V1\Complaint\ComplaintController::class, 'assign']);
    Route::post('{id}/resolve', [\App\Http\Controllers\Api\V1\Complaint\ComplaintController::class, 'resolve']);
});

// Sprint C6 — M40 BI.
Route::middleware(['auth:sanctum'])->prefix('bi')->group(function (): void {
    Route::get('kpis', [\App\Http\Controllers\Api\V1\Bi\BiController::class, 'kpis']);
    Route::post('kpis/run', [\App\Http\Controllers\Api\V1\Bi\BiController::class, 'runSnapshot']);
    Route::get('reports/revenue-breakdown', [\App\Http\Controllers\Api\V1\Bi\BiController::class, 'revenueBreakdown']);
});

// Sprint C1 — M41 Notification center.
Route::middleware(['auth:sanctum'])->prefix('notifications')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\Api\V1\Notification\NotificationController::class, 'index']);
    Route::get('unread-count', [\App\Http\Controllers\Api\V1\Notification\NotificationController::class, 'unreadCount']);
    Route::post('{id}/read', [\App\Http\Controllers\Api\V1\Notification\NotificationController::class, 'markAsRead']);
    Route::post('read-all', [\App\Http\Controllers\Api\V1\Notification\NotificationController::class, 'markAllAsRead']);
});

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
Route::middleware(['auth:sanctum'])->prefix('configuration')->group(function (): void {
    // Policy CRUD — one URL per business rule type.
    Route::prefix('policies/{type}')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Api\V1\Configuration\PolicyController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\V1\Configuration\PolicyController::class, 'store']);
        Route::get('{id}', [\App\Http\Controllers\Api\V1\Configuration\PolicyController::class, 'show']);
        Route::match(['put', 'patch'], '{id}', [\App\Http\Controllers\Api\V1\Configuration\PolicyController::class, 'update']);
        Route::delete('{id}', [\App\Http\Controllers\Api\V1\Configuration\PolicyController::class, 'destroy']);
    });

    // Document numbering.
    Route::get('document-sequences', [\App\Http\Controllers\Api\V1\Configuration\DocumentSequenceController::class, 'index']);
    Route::post('document-sequences', [\App\Http\Controllers\Api\V1\Configuration\DocumentSequenceController::class, 'store']);
    Route::patch('document-sequences/{id}', [\App\Http\Controllers\Api\V1\Configuration\DocumentSequenceController::class, 'update']);
    Route::post('document-sequences/next', [\App\Http\Controllers\Api\V1\Configuration\DocumentSequenceController::class, 'next']);

    // ??? Module 8 ? PromoCodes + YieldRules ?????????????????????????
    Route::get('promo-codes', [PromoCodeController::class, 'list']);
    Route::post('promo-codes', [PromoCodeController::class, 'create']);
    Route::get('promo-codes/{id}', [PromoCodeController::class, 'get']);
    Route::delete('promo-codes/{id}', [PromoCodeController::class, 'destroy']);

    Route::get('yield-rules', [YieldRuleController::class, 'list']);
    Route::post('yield-rules', [YieldRuleController::class, 'create']);
    Route::delete('yield-rules/{id}', [YieldRuleController::class, 'destroy']);
});

