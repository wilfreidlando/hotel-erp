<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| API Routes — Établissement (exploitation)
// |--------------------------------------------------------------------------
// |
// | Surface /api/v1/establishment/* — personnel d'exploitation.
// | Middleware : auth:sanctum + ScopeToCurrentEstablishment +
// | establishment.active (SA-10 : bloque un établissement en attente
// | de validation ou refusé, et la souscription groupe suspendue).
// |
// | Ce qui se gère ici :
// |   - Toute l'exploitation hôtelière d'un établissement
// |   - Configuration métier (taxes, politiques, tarifs, modèles)
// |   - Structure physique (chambres, équipements)
// |   - Personnel (rôles internes, départements, terminaux)
// |   - Données d'exploitation (réservations, folios, POS, stocks, etc.)
// |
// | Ce qui n'est PAS ici :
// |   - Configuration plateforme (catalogue plans) — c'est /platform/*
// |   - Souscription — c'est /group/*
// |   - Consolidation inter-établissements — c'est /group/*
// |   - Édition des marques — c'est /group/brands/*
// |
// | Le périmètre établissement se subdivise en deux modes :
// |   - Back-office en ligne (navigation web depuis un poste)
// |   - Terminal hors-ligne (tablette de terrain)
// | Les deux partagent le même middleware stack ; le terminal passe
// | par PowerSync avec un JWT dédié (Sync\IssuePowerSyncTokenController).
*/

use App\Http\Controllers\Api\V1\Accounting\AccountingController;
use App\Http\Controllers\Api\V1\Billing\BillingController;
use App\Http\Controllers\Api\V1\Folio\FolioController;
use App\Http\Middleware\ScopeToCurrentEstablishment;
use App\Http\Controllers\Api\V1\Bi\BiController;
use App\Http\Controllers\Api\V1\Complaint\ComplaintController;
use App\Http\Controllers\Api\V1\Configuration\CurrencyController;
use App\Http\Controllers\Api\V1\Configuration\DocumentSequenceController;
use App\Http\Controllers\Api\V1\Configuration\DocumentTemplateController;
use App\Http\Controllers\Api\V1\Document\DocumentsController;
use App\Http\Controllers\Api\V1\Configuration\EmailTemplateController;
use App\Http\Controllers\Api\V1\Configuration\PolicyController;
use App\Http\Controllers\Api\V1\Configuration\RatePeriodController;
use App\Http\Controllers\Api\V1\Configuration\RoleThresholdController;
use App\Http\Controllers\Api\V1\Configuration\SmsTemplateController;
use App\Http\Controllers\Api\V1\Configuration\TaxController;
use App\Http\Controllers\Api\V1\Configuration\WorkflowController;
// Trouvé hors périmètre (Chantier 2, 22 août 2026), corrigé au passage :
// cette classe n'a jamais existé sous ce namespace — le contrôleur
// réel vit dans `App\Domain\Media\Http\` (placement DDD, cohérent avec
// le reste du domaine Media). L'import qualifiait toujours un
// alias `MediaAttachmentController` valide côté PHP (les tableaux
// `[X::class, 'method']` n'exigent pas que la classe existe pour être
// écrits), donc invisible en usage HTTP normal jusqu'à ce qu'une
// route `establishment/media/*` soit réellement appelée — mais fatal
// à `php artisan route:list`/`route:cache`, qui résolvent chaque
// contrôleur pour construire la table.
use App\Domain\Media\Http\MediaAttachmentController;
use App\Http\Controllers\Api\V1\Establishment\EstablishmentPermissionController;
use App\Http\Controllers\Api\V1\Establishment\EstablishmentPermissionOverrideController;
use App\Http\Controllers\Api\V1\Establishment\EstablishmentRoleController;
use App\Http\Controllers\Api\V1\Establishment\EstablishmentSetupController;
use App\Http\Controllers\Api\V1\Guest\GuestController;
use App\Http\Controllers\Api\V1\Guest\GuestPreferenceAndLoyaltyController;
use App\Http\Controllers\Api\V1\Housekeeping\HousekeepingTaskController;
use App\Http\Controllers\Api\V1\Identity\AuthController;
use App\Http\Controllers\Api\V1\Identity\AuditLogController;
use App\Http\Controllers\Api\V1\Identity\InvitationController;
use App\Http\Controllers\Api\V1\Identity\RoleController;
use App\Http\Controllers\Api\V1\Identity\SessionController;
use App\Http\Controllers\Api\V1\Identity\UserController;
use App\Http\Controllers\Api\V1\Integration\IntegrationController;
use App\Http\Controllers\Api\V1\Inventory\InventoryController;
use App\Http\Controllers\Api\V1\Maintenance\MaintenanceTicketController;
use App\Http\Controllers\Api\V1\Notification\NotificationController;
use App\Http\Controllers\Api\V1\Partner\PartnerContractsController;
use App\Http\Controllers\Api\V1\Partner\PartnersController;
use App\Http\Controllers\Api\V1\Pos\PosController;
use App\Http\Controllers\Api\V1\Purchasing\PurchasingController;
use App\Http\Controllers\Api\V1\Rate\FloorPriceController;
use App\Http\Controllers\Api\V1\Rate\PromoCodeController;
use App\Http\Controllers\Api\V1\Rate\RatePlanController;
use App\Http\Controllers\Api\V1\Rate\YieldRuleController;
use App\Http\Controllers\Api\V1\Reputation\ReviewController;
use App\Http\Controllers\Api\V1\Reservation\CheckInOutController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\RoomCategoryController;
use App\Http\Controllers\Api\V1\RoomCategoryEquipmentController;
use App\Http\Controllers\Api\V1\RoomAmenityController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\Services\MinibarController;
use App\Http\Controllers\Api\V1\Services\RoomServiceController;
use App\Http\Controllers\Api\V1\Services\SpaController;
use App\Http\Controllers\Api\V1\Sync\IssuePowerSyncTokenController;
use App\Http\Controllers\Api\V1\Sync\SyncReservationsController;
use App\Http\Controllers\Api\V1\Sync\SyncRoomsController;
use Illuminate\Support\Facades\Route;

// =====================================================================
// Configuration métier (M6) — taxes, politiques, modèles, etc.
// =====================================================================
// =====================================================================
// Mise en exploitation (Chantier 16) — accessible aussi pour les
// établissements en `draft` ou `paused`, sinon l'opérateur ne pourrait
// jamais les activer. Le middleware `establishment.active` est omis
// volontairement sur ce bloc. ADR-0043 §3.3.
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class])
    ->prefix('establishment')
    ->group(function (): void {
        // Étape 1 fondation rôles (chantier 17, 17 août 2026) : la
        // page setup est lisible par tout membre, mais l'activation et
        // la mise en pause sont des actes administratifs forts. On
        // restreint aux rôles qui, selon la matrice du seeder, portent
        // `establishment.config.update` (director, administrator).
        Route::get('{id}/setup', [EstablishmentSetupController::class, 'show'])
            ->middleware('require.permission:establishment.config.read');
        Route::post('{id}/activate', [EstablishmentSetupController::class, 'activate'])
            ->middleware('require.permission:establishment.config.update');
        Route::post('{id}/pause', [EstablishmentSetupController::class, 'pause'])
            ->middleware('require.permission:establishment.config.update');
    });

// =====================================================================
// Structure physique (M1) — bâtiments, ailes, étages
// =====================================================================
// Chantier 30 (25 août 2026) — signalé par un test utilisateur réel :
// impossible de créer un bâtiment depuis l'écran de mise en
// exploitation. `StructureController` (namespace `Api\V1\Establishment\
// Structure`, écrit pour résoudre l'établissement via l'en-tête
// `X-Establishment-Id` comme tout ce fichier) était enregistré dans
// `routes/api.group.php`, sous un préfixe portant explicitement
// `{establishmentId}` — jamais le patron de ce contrôleur, jamais
// appelé ainsi par le client API (`/establishments/{id}/structure/...`,
// sans même le préfixe `group/`). Ces routes n'ont donc jamais été
// atteignables depuis l'écran qui les consomme. Déplacées ici, sans
// le paramètre d'URL que le contrôleur n'a jamais lu ; mêmes
// permissions que `setup`/`activate`/`pause` ci-dessus — c'est le
// même geste administratif (M1, processus P1).
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/structure')
    ->group(function (): void {
        Route::get('buildings', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'listBuildings'])
            ->middleware('require.permission:establishment.config.read');
        Route::post('buildings', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'createBuilding'])
            ->middleware('require.permission:establishment.config.update');
        Route::patch('buildings/{id}', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'updateBuilding'])
            ->middleware('require.permission:establishment.config.update');
        Route::delete('buildings/{id}', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'deleteBuilding'])
            ->middleware('require.permission:establishment.config.update');
        Route::get('buildings/{buildingId}/wings', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'listWings'])
            ->middleware('require.permission:establishment.config.read');
        Route::post('buildings/{buildingId}/wings', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'createWing'])
            ->middleware('require.permission:establishment.config.update');
        Route::get('buildings/{buildingId}/floors', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'listFloors'])
            ->middleware('require.permission:establishment.config.read');
        Route::post('buildings/{buildingId}/floors', [\App\Http\Controllers\Api\V1\Establishment\Structure\StructureController::class, 'createFloor'])
            ->middleware('require.permission:establishment.config.update');
    });

// =====================================================================
// Configuration métier (M6) — taxes, politiques, modèles, etc.
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/configuration')
    ->group(function (): void {
        Route::prefix('policies/{type}')->group(function (): void {
            Route::get('/', [PolicyController::class, 'index']);
            Route::post('/', [PolicyController::class, 'store']);
            Route::get('{id}', [PolicyController::class, 'show']);
            Route::match(['put', 'patch'], '{id}', [PolicyController::class, 'update']);
            Route::delete('{id}', [PolicyController::class, 'destroy']);
        });

        Route::apiResource('taxes', TaxController::class);
        Route::apiResource('currencies', CurrencyController::class);
        Route::apiResource('rate-periods', RatePeriodController::class);
        Route::apiResource('document-templates', DocumentTemplateController::class);
        Route::apiResource('email-templates', EmailTemplateController::class);
        Route::apiResource('sms-templates', SmsTemplateController::class);
        Route::apiResource('workflows', WorkflowController::class);
        Route::post('workflows/{id}/evaluate', [WorkflowController::class, 'evaluate']);
        // Chantier 30 — catalogue fermé (voir DefaultWorkflowSeeder) :
        // seul le réglage d'une étape déjà seedée est exposé, jamais
        // sa création ou sa suppression.
        Route::patch('workflows/{id}/steps/{stepId}', [WorkflowController::class, 'updateStep']);
        Route::apiResource('role-thresholds', RoleThresholdController::class);

        Route::apiResource('document-sequences', DocumentSequenceController::class)
            ->except(['destroy']);
        Route::post('document-sequences/next', [DocumentSequenceController::class, 'next']);

        // Chantier 28 — M8-É11 : `Route::apiResource` enregistrait
        // `index`/`store`/`show`/`update`, quatre méthodes qu'aucun des
        // deux contrôleurs n'implémente (`list`/`get`/`create`/`destroy`
        // pour PromoCode ; `list`/`create`/`destroy` pour YieldRule,
        // sans `get` ni `update` du tout) — confirmé par
        // `route:list --json` : chaque route pointait vers une méthode
        // absente, 500 systématique. `GET/POST /promo-codes` et
        // `GET/POST /yield-rules` — les deux seuls appels que fait le
        // front — n'avaient donc jamais fonctionné. Enregistrement
        // explicite, aligné sur les méthodes qui existent réellement ;
        // `update` reste absent des deux contrôleurs (hors périmètre de
        // ce lot, non demandé par les règles M8-14/M8-10 aujourd'hui).
        Route::get('promo-codes', [PromoCodeController::class, 'list']);
        Route::post('promo-codes', [PromoCodeController::class, 'create']);
        Route::get('promo-codes/{id}', [PromoCodeController::class, 'get']);
        Route::delete('promo-codes/{id}', [PromoCodeController::class, 'destroy']);

        Route::get('yield-rules', [YieldRuleController::class, 'list']);
        Route::post('yield-rules', [YieldRuleController::class, 'create']);
        Route::delete('yield-rules/{id}', [YieldRuleController::class, 'destroy']);

        // Chantier 28 — M8-5/M8-É3/D-077
        Route::get('floor-prices', [FloorPriceController::class, 'list']);
        Route::post('floor-prices', [FloorPriceController::class, 'create']);
        Route::delete('floor-prices/{id}', [FloorPriceController::class, 'destroy']);
    });

// =====================================================================
// Chambres et catégories (M2 + M3)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/room-categories')
    ->group(function (): void {
        // Étape 1 fondation rôles (chantier 17, 17 août 2026) :
        // les opérations sur les catégories de chambres sont des
        // actes administratifs (qui modifient la grille commerciale).
        // On les restreint à `establishment.config.update` (director +
        // administrator selon la matrice du seeder). Sans cette
        // garde, un réceptionniste peut renommer une catégorie.
        Route::apiResource('/', RoomCategoryController::class, ['as' => 'room-category'])
            ->middleware('require.permission:establishment.config.update');
        Route::post('change-room', [RoomCategoryController::class, 'changeRoomCategory'])
            ->middleware('require.permission:establishment.config.update');
        Route::apiResource('{categoryId}/equipment', RoomCategoryEquipmentController::class)
            ->middleware('require.permission:establishment.config.update');
        // Photos : servies par le service polymorphe /establishment/media
        // (Phase 1) avec subject_type = "App\\Domain\\RoomCategory\\Models\\RoomCategory"
        // et kind = "photo". Plus de CRUD legacy par catégorie.
    });

    // =====================================================================
    // M39 + tous modules — Médias polymorphiques (photos, plans, avatars, …)
    // =====================================================================
    // Service polymorphe : un seul endpoint pour tous les modules
    // producteurs (M2 Room, M3 RoomCategory, futur M34 Product, M16
    // Maintenance, M1 Establishment, M4 User avatar, …). La paire
    // (subject_type, kind) discrimine l'usage.
    // — Lecture (GET) : aucune permission requise. Toute personne
    //   authentifiée sur l'établissement voit les photos attachées aux
    //   sujets qu'elle consulte.
    // — Écriture / suppression : AUCUNE permission dédiée. Le média
    //   est une **sous-ressource** de l'entité parente (article,
    //   chambre, réservation, …). L'opérateur qui peut muter l'entité
    //   parente (permission catalogue sur le module parent : inventory,
    //   room, …) peut muter ses médias. La garde `auth:sanctum` +
    //   `ScopeToCurrentEstablishment` + `establishment.active` isole
    //   déjà l'accès par établissement. Pas de permission-catalogue
    //   supplémentaire — éviter la double-gate qui forçait l'opérateur
    //   à cumuler deux permissions pour la même action métier.
    Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
        ->prefix('establishment/media')
        ->group(function (): void {
            Route::get('/', [MediaAttachmentController::class, 'index']);
            Route::get('{id}', [MediaAttachmentController::class, 'show']);
            Route::get('{id}/url', [MediaAttachmentController::class, 'storageUrl']);

            Route::post('/', [MediaAttachmentController::class, 'store']);
            Route::patch('{id}', [MediaAttachmentController::class, 'update']);
            Route::delete('{id}', [MediaAttachmentController::class, 'destroy']);
            Route::post('{id}/reorder', [MediaAttachmentController::class, 'reorder']);
            Route::post('{id}/anonymise', [MediaAttachmentController::class, 'anonymise']);
        });

Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/rooms')
    ->group(function (): void {
        // Étape 1 fondation rôles (chantier 17, 17 août 2026) :
        // chaque route M2 est gatée par la permission catalogue
        // correspondante. La matrice du RoleAndPermissionCatalogSeeder
        // détermine qui peut faire quoi — un réceptionniste peut
        // consulter et attribuer, un maintenance_lead peut bloquer,
        // un housekeeper peut changer le statut, etc.
        Route::get('/', [RoomController::class, 'index'])
            ->middleware('require.permission:establishment.room.list');
        Route::post('/', [RoomController::class, 'store'])
            ->middleware('require.permission:establishment.room.update');
        // Chantier 2 (Vague 4, 22 août 2026) — les trois routes
        // statiques ci-dessous DOIVENT être déclarées avant
        // `{id}` : Laravel résout par ordre d'enregistrement, et
        // `GET establishment/rooms/{id}` capturait jusqu'ici
        // `rack`/`cleaning-board`/`cartography` comme s'ils étaient
        // un identifiant de chambre — chaque appel à ces trois
        // écrans échouait en base (`invalid input syntax for type
        // uuid`), le plan des chambres était inatteignable. Aucun
        // test HTTP n'existait sur ces routes pour le révéler.
        Route::get('rack', [RoomController::class, 'rack'])
            ->middleware('require.permission:establishment.room.list');
        Route::get('cleaning-board', [RoomController::class, 'cleaningBoard'])
            ->middleware('require.permission:establishment.room.list');
        Route::get('cartography', [RoomController::class, 'cartography'])
            ->middleware('require.permission:establishment.room.list');
        Route::get('{id}', [RoomController::class, 'show'])
            ->middleware('require.permission:establishment.room.read');
        Route::patch('{id}', [RoomController::class, 'update'])
            ->middleware('require.permission:establishment.room.update');
        Route::delete('{id}', [RoomController::class, 'destroy'])
            ->middleware('require.permission:establishment.room.update');
        Route::post('{id}/status', [RoomController::class, 'changeStatus'])
            ->middleware('require.permission:establishment.room.change_status');
        Route::post('{id}/block', [RoomController::class, 'block'])
            ->middleware('require.permission:establishment.room.block');
        Route::post('{id}/unblock', [RoomController::class, 'unblock'])
            ->middleware('require.permission:establishment.room.block');
        Route::get('{id}/history', [RoomController::class, 'history'])
            ->middleware('require.permission:establishment.room.read');
        Route::post('{id}/assign', [RoomController::class, 'assign'])
            ->middleware('require.permission:establishment.room.assign');
        Route::post('{id}/housekeeping/done', [RoomController::class, 'markHousekeepingDone'])
            ->middleware('require.permission:establishment.room.change_status');
        // Phase 3 — équipement réel + coordonnées plan d'étage
        Route::post('{id}/equipment', [RoomAmenityController::class, 'attachEquipment'])
            ->middleware('require.permission:establishment.room.update');
        Route::delete('{id}/equipment/{equipmentId}', [RoomAmenityController::class, 'detachEquipment'])
            ->middleware('require.permission:establishment.room.update');
        Route::patch('{id}/coordinates', [RoomAmenityController::class, 'updateCoordinates'])
            ->middleware('require.permission:establishment.room.update');
    });

// =====================================================================
// Stockage documentaire (M39) — voûte des documents importés
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/documents')
    ->group(function (): void {
        Route::get('quota', [DocumentsController::class, 'quota'])
            ->middleware('require.permission:establishment.document.list');
        Route::get('/', [DocumentsController::class, 'index'])
            ->middleware('require.permission:establishment.document.list');
        Route::post('/', [DocumentsController::class, 'store'])
            ->middleware('require.permission:establishment.document.create');
        Route::get('{id}', [DocumentsController::class, 'show'])
            ->middleware('require.permission:establishment.document.read');
        Route::post('{id}/versions', [DocumentsController::class, 'appendVersion'])
            ->middleware('require.permission:establishment.document.create');
        Route::post('{id}/anonymise', [DocumentsController::class, 'anonymise'])
            ->middleware('require.permission:establishment.document.anonymise');
    });

// =====================================================================
// Partenaires B2B et compte débiteur (M12)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/partners')
    ->group(function (): void {
        Route::get('/', [PartnersController::class, 'index'])
            ->middleware('require.permission:establishment.partner.list');
        Route::post('/', [PartnersController::class, 'store'])
            ->middleware('require.permission:establishment.partner.create');
        Route::get('{id}', [PartnersController::class, 'show'])
            ->middleware('require.permission:establishment.partner.read');
        Route::patch('{id}', [PartnersController::class, 'update'])
            ->middleware('require.permission:establishment.partner.update');

        Route::get('{partnerId}/contracts', [PartnerContractsController::class, 'index'])
            ->middleware('require.permission:establishment.partner_contract.list');
        Route::post('{partnerId}/contracts', [PartnerContractsController::class, 'store'])
            ->middleware('require.permission:establishment.partner_contract.create');
        Route::patch('{partnerId}/contracts/{contractId}', [PartnerContractsController::class, 'update'])
            ->middleware('require.permission:establishment.partner_contract.update');
    });

// =====================================================================
// Réservations et séjours (M9 + M14)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/reservations')
    ->group(function (): void {
        // D-090 — câblage `require.permission` sur les routes critiques
        // (cf. audit-session 26/08 §C.3 — RBAC granulaire non enforced
        // sur les routes opérationnelles). LECTURE = `.list`/`.read`,
        // ÉCRITURE = `.create`/`.update`/`.cancel`/etc.
        Route::get('/', [ReservationController::class, 'index'])
            ->middleware('require.permission:establishment.reservation.list');
        Route::post('/', [ReservationController::class, 'store'])
            ->middleware('require.permission:establishment.reservation.create');
        // ADR-0063 — réservation de groupe (mère + N chambres filles).
        Route::post('group', [ReservationController::class, 'storeGroup'])
            ->middleware('require.permission:establishment.reservation.create');
        Route::get('availability', [ReservationController::class, 'availability'])
            ->middleware('require.permission:establishment.reservation.read');
        Route::post('quote', [ReservationController::class, 'quote'])
            ->middleware('require.permission:establishment.reservation.create');
        Route::get('by-reference/{reference}', [ReservationController::class, 'showByReference'])
            ->middleware('require.permission:establishment.reservation.read');
        Route::get('{id}', [ReservationController::class, 'show'])
            ->middleware('require.permission:establishment.reservation.read');
        Route::patch('{id}', [ReservationController::class, 'update'])
            ->middleware('require.permission:establishment.reservation.update');
        Route::post('{id}/confirm', [ReservationController::class, 'confirm'])
            ->middleware('require.permission:establishment.reservation.confirm');
        Route::post('{id}/cancel', [ReservationController::class, 'cancel'])
            ->middleware('require.permission:establishment.reservation.cancel');
        Route::post('{id}/no-show', [ReservationController::class, 'markNoShow'])
            ->middleware('require.permission:establishment.reservation.no_show');
        Route::post('{id}/extend', [ReservationController::class, 'extend'])
            ->middleware('require.permission:establishment.reservation.extend');
        Route::post('{id}/shorten', [ReservationController::class, 'shorten'])
            ->middleware('require.permission:establishment.reservation.update');
        Route::post('{id}/transfer', [ReservationController::class, 'transfer'])
            ->middleware('require.permission:establishment.reservation.transfer');
        Route::post('{id}/guarantee', [ReservationController::class, 'takeGuarantee'])
            ->middleware('require.permission:establishment.reservation.take_guarantee');
        Route::get('{id}/audit', [ReservationController::class, 'audit'])
            ->middleware('require.permission:establishment.audit_log.read');
        Route::post('{id}/check-in', [CheckInOutController::class, 'checkIn'])
            ->middleware('require.permission:establishment.reservation.check_in');
        Route::post('{id}/check-out', [CheckInOutController::class, 'checkOut'])
            ->middleware('require.permission:establishment.reservation.check_out');
    });

// =====================================================================
// Clients hébergés (M24) — fiche par établissement, isolation stricte
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/guests')
    ->group(function (): void {
        Route::get('/', [GuestController::class, 'index'])
            ->middleware('require.permission:establishment.guest.list');
        Route::get('search', [GuestController::class, 'search'])
            ->middleware('require.permission:establishment.guest.list');
        Route::get('{id}', [GuestController::class, 'show'])
            ->middleware('require.permission:establishment.guest.read');
        Route::post('/', [GuestController::class, 'create'])
            ->middleware('require.permission:establishment.guest.create');
        Route::post('{id}/blacklist', [GuestController::class, 'blacklist'])
            ->middleware('require.permission:establishment.guest.blacklist');
        Route::post('{id}/lift-blacklist', [GuestController::class, 'liftBlacklist'])
            ->middleware('require.permission:establishment.guest.lift_blacklist');

        // Préférences + fidélité (M25 + M26)
        Route::get('{id}/preferences', [GuestPreferenceAndLoyaltyController::class, 'listPreferences'])
            ->middleware('require.permission:establishment.guest.read');
        Route::post('{id}/preferences', [GuestPreferenceAndLoyaltyController::class, 'upsertPreference'])
            ->middleware('require.permission:establishment.guest.update');
        Route::delete('{id}/preferences/{key}', [GuestPreferenceAndLoyaltyController::class, 'deletePreference'])
            ->middleware('require.permission:establishment.guest.update');
        Route::get('{id}/loyalty', [GuestPreferenceAndLoyaltyController::class, 'loyaltyProfile'])
            ->middleware('require.permission:establishment.guest.read');
        Route::post('loyalty/redeem', [GuestPreferenceAndLoyaltyController::class, 'redeem'])
            ->middleware('require.permission:establishment.guest.update');
        Route::get('loyalty/tiers', [GuestPreferenceAndLoyaltyController::class, 'tiers'])
            ->middleware('require.permission:establishment.guest.read');
    });

// =====================================================================
// Opérations hôtelières (M15 + M16 + M17 + M18)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/housekeeping-tasks')
    ->group(function (): void {
        Route::get('/', [HousekeepingTaskController::class, 'index'])
            ->middleware('require.permission:establishment.housekeeping.read');
        Route::post('/', [HousekeepingTaskController::class, 'store'])
            ->middleware('require.permission:establishment.housekeeping.plan');
        Route::post('generate-daily', [HousekeepingTaskController::class, 'generateDaily'])
            ->middleware('require.permission:establishment.housekeeping.plan');
        Route::get('{id}', [HousekeepingTaskController::class, 'show'])
            ->middleware('require.permission:establishment.housekeeping.read');
        Route::post('{id}/start', [HousekeepingTaskController::class, 'start'])
            ->middleware('require.permission:establishment.housekeeping.assign');
        Route::post('{id}/complete', [HousekeepingTaskController::class, 'complete'])
            ->middleware('require.permission:establishment.housekeeping.assign');
        Route::post('{id}/inspect', [HousekeepingTaskController::class, 'inspect'])
            ->middleware('require.permission:establishment.housekeeping.inspect');
        Route::post('{id}/reject', [HousekeepingTaskController::class, 'reject'])
            ->middleware('require.permission:establishment.housekeeping.reject');
        Route::post('{id}/reassign', [HousekeepingTaskController::class, 'reassign'])
            ->middleware('require.permission:establishment.housekeeping.assign');
        Route::post('{id}/signal-anomaly', [HousekeepingTaskController::class, 'signalAnomaly'])
            ->middleware('require.permission:establishment.maintenance.create');
        Route::post('{id}/cancel', [HousekeepingTaskController::class, 'cancel'])
            ->middleware('require.permission:establishment.housekeeping.assign');
    });

Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/maintenance-tickets')
    ->group(function (): void {
        Route::get('/', [MaintenanceTicketController::class, 'index'])
            ->middleware('require.permission:establishment.maintenance.read');
        Route::post('/', [MaintenanceTicketController::class, 'store'])
            ->middleware('require.permission:establishment.maintenance.create');
        Route::get('{id}', [MaintenanceTicketController::class, 'show'])
            ->middleware('require.permission:establishment.maintenance.read');
        Route::post('{id}/start', [MaintenanceTicketController::class, 'start'])
            ->middleware('require.permission:establishment.maintenance.resolve');
        Route::post('{id}/resolve', [MaintenanceTicketController::class, 'resolve'])
            ->middleware('require.permission:establishment.maintenance.resolve');
        Route::post('{id}/cancel', [MaintenanceTicketController::class, 'cancel'])
            ->middleware('require.permission:establishment.maintenance.resolve');
        Route::post('{id}/close', [MaintenanceTicketController::class, 'close'])
            ->middleware('require.permission:establishment.maintenance.close');
    });

// =====================================================================
// Tarification (M8)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/rate-plans')
    ->group(function (): void {
        Route::get('/', [RatePlanController::class, 'index']);
        Route::post('/', [RatePlanController::class, 'store']);
        Route::get('{id}', [RatePlanController::class, 'show']);
        Route::match(['put', 'patch'], '{id}', [RatePlanController::class, 'update']);
        Route::delete('{id}', [RatePlanController::class, 'destroy']);
        Route::put('{id}/room-categories', [RatePlanController::class, 'attachRoomCategories']);
        Route::post('{id}/daily-rates', [RatePlanController::class, 'setDailyRate']);
        Route::get('{id}/calculate', [RatePlanController::class, 'calculate']);
        // Chantier 28 — M8-2/M8-20 (D-078) : jusqu'ici inexistantes,
        // PublishRatePlanAction n'était atteignable par aucune route.
        Route::post('{id}/publish', [RatePlanController::class, 'publish']);
        Route::post('{id}/archive', [RatePlanController::class, 'archive']);
        // Chantier 30 — seul chemin retour d'un tarif archivé.
        Route::post('{id}/restore', [RatePlanController::class, 'restore']);
    });

// =====================================================================
// Intégrations (M5) — référentiel des connecteurs activés localement
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/integrations')
    ->group(function (): void {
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

// =====================================================================
// POS (M19) — restauration, bar, room service
//
// M6-C5 / D-080 — the actions that mutate money, void lines, cancel
// sales, or change room/folio state now require the granular
// permissions from the catalogue. The read-only listings (tables,
// items, sales, kitchen tickets, cash session current) stay open to
// any authenticated user inside the establishment scope, since they
// are needed by the KDS / floor plan / front-of-house roles.
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/pos')
    ->group(function (): void {
        Route::get('tables', [PosController::class, 'listTables']);
        Route::post('tables', [PosController::class, 'createTable'])
            ->middleware('require.permission:establishment.pos.write');
        Route::patch('tables/{id}', [PosController::class, 'updateTable'])
            ->middleware('require.permission:establishment.pos.write');
        Route::get('items', [PosController::class, 'listItems']);
        Route::post('items', [PosController::class, 'createItem'])
            ->middleware('require.permission:establishment.pos.write');
        Route::patch('items/{id}', [PosController::class, 'updateItem'])
            ->middleware('require.permission:establishment.pos.write');
        Route::post('sales', [PosController::class, 'openSale'])
            ->middleware('require.permission:establishment.pos.open_sale');
        Route::get('sales', [PosController::class, 'listSales']);
        Route::get('sales/{id}', [PosController::class, 'getSale']);
        Route::post('sales/{id}/lines', [PosController::class, 'addLine'])
            ->middleware('require.permission:establishment.pos.add_line');
        Route::post('sales/{id}/lines/{lineId}/send-to-kitchen', [PosController::class, 'sendLineToKitchen'])
            ->middleware('require.permission:establishment.pos.add_line');
        Route::post('sales/{id}/lines/{lineId}/void', [PosController::class, 'voidLine'])
            ->middleware('require.permission:establishment.pos.void_line');
        Route::post('sales/{id}/lines/{lineId}/serve', [PosController::class, 'markLineServed'])
            ->middleware('require.permission:establishment.pos.add_line');
        Route::post('sales/{id}/adjustments', [PosController::class, 'applyAdjustment'])
            ->middleware('require.permission:establishment.pos.apply_adjustment');
        Route::post('sales/{id}/settle', [PosController::class, 'settle'])
            ->middleware('require.permission:establishment.pos.settle');
        Route::post('sales/{id}/transfer-to-folio', [PosController::class, 'transferToFolio'])
            ->middleware('require.permission:establishment.pos.transfer_to_folio');
        Route::post('sales/{id}/cancel', [PosController::class, 'cancel'])
            ->middleware('require.permission:establishment.pos.cancel_sale');
        Route::post('sales/{id}/split', [PosController::class, 'splitSale'])
            ->middleware('require.permission:establishment.pos.transfer_to_folio');
        Route::post('sales/{id}/transfer-table', [PosController::class, 'transferTable'])
            ->middleware('require.permission:establishment.pos.transfer_to_folio');
        Route::post('sales/{targetSaleId}/merge/{pivotSaleId}', [PosController::class, 'mergeSales'])
            ->middleware('require.permission:establishment.pos.transfer_to_folio');
        Route::get('kitchen/tickets', [PosController::class, 'listKitchenTickets']);
        Route::post('kitchen/tickets/{lineId}/bump', [PosController::class, 'bumpKitchenLine']);
        Route::get('cash-session/current', [PosController::class, 'currentCashSession']);
        Route::post('cash-session/open', [PosController::class, 'openCashSession'])
            ->middleware('require.permission:establishment.cashier.open_session');
        Route::post('cash-session/{id}/close', [PosController::class, 'closeCashSession'])
            ->middleware('require.permission:establishment.cashier.close_session');
        Route::get('cash-session/{id}/z-report', [PosController::class, 'zReport'])
            ->middleware('require.permission:establishment.cashier.z_report');
    });

// =====================================================================
// Cash session workspace (M31-4 / M31-5 / M31-8) — comptage par
// coupure, mouvements hors encaissement, arrondi du rendu monnaie.
// Voisin de la surface POS mais sous son propre préfixe d'URL pour
// ne pas casser les routes existantes.
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/cash-session')
    ->group(function (): void {
        Route::get('{id}', [\App\Http\Controllers\Api\V1\Cash\CashSessionController::class, 'show']);
        Route::post('{id}/counts', [\App\Http\Controllers\Api\V1\Cash\CashSessionController::class, 'declareCounts'])
            ->middleware('require.permission:establishment.cashier.open_session');
        Route::post('{id}/movements', [\App\Http\Controllers\Api\V1\Cash\CashSessionController::class, 'declareMovement'])
            ->middleware('require.permission:establishment.cashier.open_session');
        Route::post('{id}/round-change', [\App\Http\Controllers\Api\V1\Cash\CashSessionController::class, 'roundChange']);
    });

// =====================================================================
// Facturation et caisse (M30 + M31)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/billing')
    ->group(function (): void {
        Route::get('invoices', [BillingController::class, 'listInvoices']);
        Route::get('invoices/{id}', [BillingController::class, 'getInvoice']);
        Route::get('invoices/{id}/pdf', [BillingController::class, 'downloadPdf']);
        Route::post('invoices/{id}/issue', [BillingController::class, 'issueInvoice']);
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
        // Chantier 5, Lot 4 (M31-É1) — `establishment/billing/cash-sessions/*`
        // supprimé : deuxième point d'entrée mort pour la même
        // opération, sans appelant réel (`BillingClient` l'exposait
        // mais aucun écran ne l'appelait — vérifié par recherche
        // exhaustive). Le seul chemin réellement câblé côté client
        // (`PosClient`, `cash-session-page.tsx`) est
        // `establishment/pos/cash-session/*`, désormais le seul.
    });

// =====================================================================
// Folio (M30) — chantier 5, Lot 3
// =====================================================================
// Poster une charge, encaisser, clore : jusqu'ici uniquement embarqué
// dans le parcours check-in/check-out. `FoliosClient` (front) ciblait
// déjà ces URLs, sans route en face côté serveur — 404 systématique.
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/folios')
    ->group(function (): void {
        // Chantier 2 (23 août 2026) — `FoliosClient` (front) ciblait
        // ces cinq routes de lecture/ouverture depuis toujours
        // (Sprint F3-T1) sans qu'aucune n'existe côté serveur : la
        // page de détail réservation et l'écran de compte client ne
        // pouvaient jamais charger le moindre folio.
        Route::get('/', [FolioController::class, 'index'])
            ->middleware('require.permission:establishment.folio.read');
        Route::post('/', [FolioController::class, 'store']);
        Route::get('{id}', [FolioController::class, 'show'])
            ->middleware('require.permission:establishment.folio.read');
        Route::get('{id}/lines', [FolioController::class, 'lines'])
            ->middleware('require.permission:establishment.folio.read');
        Route::get('{id}/audit', [FolioController::class, 'audit'])
            ->middleware('require.permission:establishment.folio.read');
        Route::post('{id}/charges', [FolioController::class, 'postCharge']);
        Route::post('{id}/payments', [FolioController::class, 'recordPayment']);
        Route::post('{id}/close', [FolioController::class, 'close']);
    });

// =====================================================================
// Services (M17 + M18 + M20 + M21)
// M6-C5 — write actions gated by `establishment.minibar.declare` and
// `establishment.room_service.create`. Read actions stay open.
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/services')
    ->group(function (): void {
        Route::get('room-service/items', [RoomServiceController::class, 'listItems']);
        Route::get('room-service/orders', [RoomServiceController::class, 'listOrders']);
        Route::post('room-service/orders', [RoomServiceController::class, 'createOrder'])
            ->middleware('require.permission:establishment.room_service.create');

        Route::get('minibar/inventory', [MinibarController::class, 'listInventory']);
        Route::get('minibar/consumptions', [MinibarController::class, 'listConsumptions']);
        Route::post('minibar/consumptions', [MinibarController::class, 'declareConsumption'])
            ->middleware('require.permission:establishment.minibar.declare');

        Route::get('spa/resources', [SpaController::class, 'listResources']);
        Route::get('spa/practitioners', [SpaController::class, 'listPractitioners']);
        Route::get('spa/services', [SpaController::class, 'listServices']);
        Route::get('spa/bookings', [SpaController::class, 'listBookings']);
        Route::post('spa/bookings', [SpaController::class, 'createBooking']);
    });

// =====================================================================
// Stocks (M34)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/inventory')
    ->group(function (): void {
        // Warehouses — explicit routes so the controller method names
        // match the resource convention (index/store/show/update/destroy).
        Route::get('warehouses', [InventoryController::class, 'listWarehouses']);
        Route::post('warehouses', [InventoryController::class, 'createWarehouse']);
        Route::get('warehouses/{id}', [InventoryController::class, 'showWarehouse']);
        Route::patch('warehouses/{id}', [InventoryController::class, 'updateWarehouse']);
        Route::delete('warehouses/{id}', [InventoryController::class, 'destroyWarehouse']);

        // Items.
        Route::get('items', [InventoryController::class, 'listItems']);
        Route::post('items', [InventoryController::class, 'createItem']);
        Route::post('items/{id}/archive', [InventoryController::class, 'archiveItem']);
        Route::post('items/{id}/restore', [InventoryController::class, 'restoreItem']);
        Route::get('items/{id}', [InventoryController::class, 'showItem']);
        Route::patch('items/{id}', [InventoryController::class, 'updateItem']);
        Route::delete('items/{id}', [InventoryController::class, 'destroyItem']);
        Route::get('items-needing-reorder', [InventoryController::class, 'itemsNeedingReorder']);
        Route::get('items/{id}/levels', [InventoryController::class, 'itemLevels']);
        Route::get('items/{id}/movements', [InventoryController::class, 'itemMovements']);
        Route::get('items/{id}/lots', [InventoryController::class, 'itemLots']);

        // Movements.
        Route::get('movements', [InventoryController::class, 'listMovements']);
        Route::post('movements', [InventoryController::class, 'recordMovement']);

        // Transfers.
        Route::get('transfers', [InventoryController::class, 'listTransfers']);
        Route::post('transfers', [InventoryController::class, 'createTransfer']);
        Route::get('transfers/{id}', [InventoryController::class, 'showTransfer']);
        Route::post('transfers/{id}/cancel', [InventoryController::class, 'cancelTransfer']);

        // Inventory counts.
        Route::get('inventory-counts', [InventoryController::class, 'listInventoryCounts']);
        Route::post('inventory-counts', [InventoryController::class, 'createInventoryCount']);
        Route::get('inventory-counts/{id}', [InventoryController::class, 'showInventoryCount']);
        Route::post('inventory-counts/{id}/lines', [InventoryController::class, 'saveInventoryCountLines']);
        Route::get('inventory-counts/{id}/expected-items', [InventoryController::class, 'inventoryCountLines']);
        Route::post('inventory-counts/{id}/validate', [InventoryController::class, 'validateInventoryCount']);
        Route::post('inventory-counts/{id}/cancel', [InventoryController::class, 'cancelInventoryCount']);

        // Categories (Lot H) — hierarchical, two-level max.
        Route::get('categories', [InventoryController::class, 'listCategories']);
        Route::post('categories', [InventoryController::class, 'createCategory']);
        Route::patch('categories/{id}', [InventoryController::class, 'updateCategory']);
        Route::delete('categories/{id}', [InventoryController::class, 'destroyCategory']);

        // Dashboard / valuation / settings.
        Route::get('valuation', [InventoryController::class, 'valuation']);
        Route::get('dashboard', [InventoryController::class, 'dashboard']);
        Route::get('expiry-stats', [InventoryController::class, 'expiryStats']);
        Route::get('settings', [InventoryController::class, 'getSettings']);
        Route::patch('settings', [InventoryController::class, 'updateSettings']);
    });

// =====================================================================
// Achats (M33)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/purchasing')
    ->group(function (): void {
        Route::apiResource('suppliers', PurchasingController::class);
        Route::apiResource('purchase-requests', PurchasingController::class);
        Route::post('purchase-requests/{id}/submit', [PurchasingController::class, 'submitPurchaseRequest']);
        Route::post('purchase-requests/{id}/approve', [PurchasingController::class, 'approvePurchaseRequest']);
        Route::post('purchase-requests/{id}/reject', [PurchasingController::class, 'rejectPurchaseRequest']);
        Route::post('purchase-requests/{id}/convert-to-po', [PurchasingController::class, 'convertToPo']);
        Route::apiResource('purchase-orders', PurchasingController::class);
        Route::post('purchase-orders/{id}/approve', [PurchasingController::class, 'approvePurchaseOrder']);
        Route::post('purchase-orders/{id}/send', [PurchasingController::class, 'sendPurchaseOrder']);
        Route::post('purchase-orders/{id}/cancel', [PurchasingController::class, 'cancelPurchaseOrder']);
        Route::apiResource('goods-receipts', PurchasingController::class);
        Route::post('goods-receipts/{id}/validate', [PurchasingController::class, 'validateGoodsReceipt']);
        Route::apiResource('supplier-invoices', PurchasingController::class);
        Route::post('supplier-invoices/{id}/three-way-match', [PurchasingController::class, 'threeWayMatch']);
        Route::post('supplier-invoices/{id}/approve', [PurchasingController::class, 'approveSupplierInvoice']);
        Route::post('supplier-invoices/{id}/dispute', [PurchasingController::class, 'disputeSupplierInvoice']);
        Route::post('supplier-invoices/{id}/pay', [PurchasingController::class, 'paySupplierInvoice']);
        Route::get('dashboard', [PurchasingController::class, 'dashboard']);
    });

// =====================================================================
// Comptabilité (M32)
// =====================================================================
// Chantier 10 (23 août 2026), M32-É5 — aucune de ces sept routes ne
// portait de garde de permission : n'importe quel utilisateur
// authentifié de l'établissement pouvait poster une écriture manuelle
// ou exporter le FEC, pas seulement un comptable. Gardé sur le
// catalogue déjà réservé (`establishment.accounting.{read,post,export_fec}`,
// jamais consommé jusqu'ici).
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/accounting')
    ->group(function (): void {
        Route::get('chart-of-accounts', [AccountingController::class, 'chartOfAccounts'])
            ->middleware('require.permission:establishment.accounting.read');
        Route::get('general-ledger', [AccountingController::class, 'generalLedger'])
            ->middleware('require.permission:establishment.accounting.read');
        Route::get('trial-balance', [AccountingController::class, 'trialBalance'])
            ->middleware('require.permission:establishment.accounting.read');
        Route::get('journal/{id}', [AccountingController::class, 'showJournal'])
            ->middleware('require.permission:establishment.accounting.read');
        Route::post('entries', [AccountingController::class, 'postEntry'])
            ->middleware('require.permission:establishment.accounting.post');
        Route::post('lettrage/{accountCode}', [AccountingController::class, 'lettrage'])
            ->middleware('require.permission:establishment.accounting.post');
        Route::get('export/fec', [AccountingController::class, 'exportFec'])
            ->middleware('require.permission:establishment.accounting.export_fec');
    });

// =====================================================================
// Réputation et réclamations (M27 + M28)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/reviews')
    ->group(function (): void {
        Route::get('/', [ReviewController::class, 'index']);
        Route::post('/', [ReviewController::class, 'store']);
        Route::get('aggregate', [ReviewController::class, 'aggregate']);
        Route::post('{id}/respond', [ReviewController::class, 'respond']);
    });

Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/complaints')
    ->group(function (): void {
        Route::get('/', [ComplaintController::class, 'index']);
        Route::post('/', [ComplaintController::class, 'store']);
        Route::patch('{id}/status', [ComplaintController::class, 'transition']);
        Route::post('{id}/assign', [ComplaintController::class, 'assign']);
        Route::post('{id}/resolve', [ComplaintController::class, 'resolve']);
    });

// =====================================================================
// Décisionnel local (M40 — BI établissement)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/bi')
    ->group(function (): void {
        Route::get('kpis', [BiController::class, 'kpis']);
        Route::post('kpis/run', [BiController::class, 'runSnapshot']);
        Route::get('reports/revenue-breakdown', [BiController::class, 'revenueBreakdown']);
    });

// =====================================================================
// Notifications (M41)
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/notifications')
    ->group(function (): void {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('read-all', [NotificationController::class, 'markAllAsRead']);
    });

// =====================================================================
// Personnel — utilisateurs d'établissement, rôles, invitations, sessions
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/users')
    ->group(function (): void {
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

Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/invitations')
    ->group(function (): void {
        Route::get('/', [InvitationController::class, 'index']);
        Route::post('/', [InvitationController::class, 'store']);
        Route::get('{id}', [InvitationController::class, 'show']);
        Route::delete('{id}', [InvitationController::class, 'destroy']);
    });

Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/sessions')
    ->group(function (): void {
        Route::get('/', [SessionController::class, 'index']);
        Route::delete('{id}', [SessionController::class, 'destroy']);
        Route::post('revoke-others', [SessionController::class, 'revokeOthers']);
    });

// =====================================================================
// Journal d'audit — établissement scopé par X-Establishment-Id
// =====================================================================
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active'])
    ->prefix('establishment/audit-logs')
    ->group(function (): void {
        Route::get('/', [AuditLogController::class, 'index']);
    });

// =====================================================================
// Hors-ligne — PowerSync JWT, sync rooms, sync reservations
// =====================================================================
// D-086 — `terminal.active` ajouté : un terminal révoqué ne peut
// plus demander de JWT PowerSync ni pousser de mutations. Sans
// ce middleware, un terminal volé continuait à fonctionner jusqu'à
// expiration du token Sanctum.
Route::middleware(['auth:sanctum', ScopeToCurrentEstablishment::class, 'establishment.active', 'terminal.active'])
    ->prefix('establishment/sync')
    ->group(function (): void {
        Route::post('token', [IssuePowerSyncTokenController::class, 'issue']);
        Route::post('rooms', [SyncRoomsController::class, 'upsert']);
        Route::post('reservations', [SyncReservationsController::class, 'upsert']);
    });

// =====================================================================
// Auth self-service — login établissement (personnel d'exploitation)
// =====================================================================
// Auth self-service — login établissement (personnel d'exploitation)
Route::prefix('establishment/auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('mfa/challenge', [AuthController::class, 'mfaChallenge'])->middleware('throttle:mfa-challenge');
    Route::post('password/request-reset', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:password-reset');
    Route::post('password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset');
    Route::post('invitations/accept', [AuthController::class, 'acceptInvitation'])->middleware('throttle:invitation-accept');
    // From here on, all endpoints require a valid Sanctum token.
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
        Route::post('mfa/enable', [AuthController::class, 'enableMfa']);
        Route::post('mfa/verify-setup', [AuthController::class, 'verifyMfaSetup']);
        Route::delete('mfa', [AuthController::class, 'disableMfa']);
    });
});

// =====================================================================
// RBAC — rôles + permissions + overrides (ADR-0032, D-021 §3)
// Toutes les opérations sont scopées à l'établissement courant
// (ScopeToCurrentEstablishment). L'autorisation fine passe par
// les permissions granulaires (`establishment.role.*`,
// `establishment.permission.override`).
// =====================================================================
Route::middleware(['auth:sanctum', 'tenant'])
    ->prefix('establishment')
    ->group(function (): void {
        // Catalogue des permissions établissement (matrice UI).
        Route::get('permissions', [EstablishmentPermissionController::class, 'index']);

        // Gestion des rôles (catalogue + customs).
        Route::get('roles', [EstablishmentRoleController::class, 'index']);
        Route::post('roles', [EstablishmentRoleController::class, 'store']);
        Route::get('roles/{id}', [EstablishmentRoleController::class, 'show']);
        Route::patch('roles/{id}/permissions', [EstablishmentRoleController::class, 'updatePermissions']);
        Route::get('roles/{id}/permissions', [EstablishmentPermissionController::class, 'showForRole']);
        Route::delete('roles/{id}', [EstablishmentRoleController::class, 'destroy']);

        // Overrides par utilisateur (D-021 §3).
        Route::get('users/{userId}/permission-overrides', [EstablishmentPermissionOverrideController::class, 'index']);
        Route::post('users/{userId}/permission-overrides', [EstablishmentPermissionOverrideController::class, 'store']);
        Route::delete('users/{userId}/permission-overrides/{overrideId}', [EstablishmentPermissionOverrideController::class, 'destroy']);
    });
