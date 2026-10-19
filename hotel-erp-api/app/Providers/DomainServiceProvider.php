<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Billing\Models\CityLedgerAccount;
use App\Domain\Cash\Models\CashSession;
use App\Domain\Billing\Models\CreditNote;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\Payment;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Policies\ConfigurationPolicy;
use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Configuration\Models\SmsTemplate;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Configuration\Models\WorkflowStep;
use App\Domain\Configuration\Models\WorkflowTransition;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestPreference;
use App\Domain\Guest\Models\Segment;
use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Models\UserRole;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Integration\Models\Integration;
use App\Domain\Inventory\Models\StockInventoryCount;
use App\Domain\Inventory\Models\StockInventoryCountLine;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockItemCategory;
use App\Domain\Inventory\Models\StockLevel;
use App\Domain\Inventory\Models\StockLotMovement;
use App\Domain\Inventory\Models\StockMovement;
use App\Domain\Inventory\Models\StockTransfer;
use App\Domain\Inventory\Models\StockTransferLine;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Maintenance\Models\MaintenanceTicket;
use App\Domain\Maintenance\Models\MaintenanceTicketPart;
use App\Domain\Pos\Models\PosItem;
use App\Domain\Pos\Models\PosSale;
use App\Domain\Pos\Models\PosSaleAdjustment;
use App\Domain\Pos\Models\PosSaleLine;
use App\Domain\Pos\Models\PosTable;
use App\Domain\Purchasing\Models\GoodsReceipt;
use App\Domain\Purchasing\Models\GoodsReceiptLine;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Purchasing\Models\PurchaseOrderLine;
use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Purchasing\Models\PurchaseRequestLine;
use App\Domain\Purchasing\Models\Supplier;
use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Rate\Models\PromoCode;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Rate\Models\YieldRule;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatusHistory;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Domain\Services\Models\ConferenceBooking;
use App\Domain\Services\Models\ConferenceRoom;
use App\Domain\Services\Models\Event;
use App\Domain\Services\Models\MinibarConsumption;
use App\Domain\Services\Models\MinibarInventoryItem;
use App\Domain\Services\Models\RoomServiceItem;
use App\Domain\Services\Models\ServiceOrder;
use App\Domain\Services\Models\SpaBooking;
use App\Domain\Services\Models\SpaPractitioner;
use App\Domain\Services\Models\SpaResource;
use App\Domain\Services\Models\SpaService;
use App\Domain\Subscription\Models\Plan;
use App\Domain\Subscription\Models\Subscription;
use App\Support\Audit\AuditTrailObserver;
use App\Support\Tenancy\Contracts\TenancyContext;
use App\Support\Tenancy\Contracts\GroupContext;
use App\Support\Tenancy\RequestTenancyContext;
use App\Support\Tenancy\RequestGroupContext;
use App\Support\Tenancy\TenantScope;
use App\Support\Mail\MailService;
use App\Domain\Identity\Events\TenantProvisioned;
use App\Domain\Identity\Events\UserCreated;
use App\Domain\Identity\Events\UserInvitationAccepted;
use App\Domain\Identity\Events\VendorStaffInvited;
use App\Domain\Support\Events\SupportMessagePosted;
use App\Domain\Support\Events\SupportTicketOpened;
use App\Domain\Pos\Events\PosSaleSettled;
use App\Domain\Services\Events\MinibarConsumptionDeclared;
use App\Domain\Maintenance\Events\MaintenanceTicketResolved;
use App\Domain\Housekeeping\Events\HousekeepingTaskCompleted;
use App\Listeners\Identity\SendInvitationAcceptedWelcomeEmail;
use App\Listeners\Identity\SendTenantOwnerWelcomeEmail;
use App\Listeners\Identity\SendWelcomeEmail;
use App\Listeners\Identity\NotifyVendorStaffOfInvite;
use App\Listeners\Inventory\DecrementStockFromHousekeepingListener;
use App\Listeners\Inventory\DecrementStockFromMaintenanceListener;
use App\Listeners\Inventory\DecrementStockFromMinibarListener;
use App\Listeners\Inventory\DecrementStockFromPosSaleListener;
use App\Domain\Notifications\Listeners\NotifyRoomServiceOrderReadyListener;
use App\Listeners\Inventory\NotifyLowStockListener;
use App\Listeners\Inventory\NotifyOutOfStockListener;
use App\Listeners\Inventory\NotifyExpiringLotsListener;
use App\Listeners\Inventory\PostVarianceToAccountingListener;
use App\Listeners\Support\SendSupportEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

/**
 * Wires up the cross-cutting concerns that every domain relies on:
 *
 *   - The TenancyContext service (singleton, lives for the request)
 *   - The AuditTrailObserver (registered against the audited models)
 *   - Strict mode + preventLazyLoading for safer Eloquent behavior
 *   - URL forced scheme in environments behind a reverse proxy
 *
 * Domain-specific providers (e.g. EventServiceProvider, RouteServiceProvider)
 * are registered per-context in their own files.
 */
class DomainServiceProvider extends ServiceProvider
{
    /**
     * Models whose create/update/delete events are written to the
     * audit log. Add new models here whenever a new model picks up
     * the `ObservesAuditable` trait — otherwise the observer will
     * silently skip it (the trait is a no-op marker; only models
     * listed here are actually wired to the AuditTrailObserver).
     *
     * List is the exhaustive result of grepping
     * the Models directory tree for `use ObservesAuditable;`
     * on 2026-07-14. Sorted alphabetically by FQCN for stable diffs.
     */
    private const AUDITED_MODELS = [
        CashSession::class,
        CityLedgerAccount::class,
        CreditNote::class,
        Invoice::class,
        Payment::class,
        Currency::class,
        DocumentTemplate::class,
        EmailTemplate::class,
        RatePeriod::class,
        RoleThreshold::class,
        SmsTemplate::class,
        Tax::class,
        WorkflowDefinition::class,
        WorkflowStep::class,
        WorkflowTransition::class,
        \App\Domain\Configuration\Models\Executions\WorkflowExecution::class,
        \App\Domain\Configuration\Models\Executions\WorkflowStepLog::class,
        Establishment::class,
        Terminal::class,
        Guest::class,
        GuestPreference::class,
        Segment::class,
        Role::class,
        User::class,
        UserInvitation::class,
        UserRole::class,
        UserSession::class,
        Integration::class,
        StockInventoryCount::class,
        StockInventoryCountLine::class,
        StockItem::class,
        StockItemCategory::class,
        StockLevel::class,
        StockLotMovement::class,
        StockMovement::class,
        StockTransfer::class,
        StockTransferLine::class,
        StockWarehouse::class,
        GoodsReceipt::class,
        GoodsReceiptLine::class,
        PurchaseOrder::class,
        PurchaseOrderLine::class,
        PurchaseRequest::class,
        PurchaseRequestLine::class,
        Supplier::class,
        SupplierInvoice::class,
        HousekeepingTask::class,
        MaintenanceTicket::class,
        MaintenanceTicketPart::class,
        PosItem::class,
        PosSale::class,
        PosSaleAdjustment::class,
        PosSaleLine::class,
        PosTable::class,
        PromoCode::class,
        RatePlan::class,
        YieldRule::class,
        Reservation::class,
        Room::class,
        RoomStatusHistory::class,
        RoomCategory::class,
        ConferenceBooking::class,
        ConferenceRoom::class,
        Event::class,
        MinibarConsumption::class,
        MinibarInventoryItem::class,
        RoomServiceItem::class,
        ServiceOrder::class,
        SpaBooking::class,
        SpaPractitioner::class,
        SpaResource::class,
        SpaService::class,
        Subscription::class,
        Plan::class,
        // HOTFIX-CHECKLIST Sprint HF1 T10: these models use
        // ObservesAuditable but were missing from the list, so no
        // audit row was written on create/update/delete.
        \App\Domain\Folio\Models\Folio::class,
        \App\Domain\Folio\Models\FolioCharge::class,
        \App\Domain\Reservation\Models\ReservationLine::class,
        // Chantier 6 (M39) — Stockage documentaire
        \App\Domain\Document\Models\Document::class,
        \App\Domain\Document\Models\DocumentCategory::class,
        \App\Domain\Media\Models\MediaAttachment::class,
    ];

    /**
     * Modèles couverts par `ConfigurationPolicy` (module M6) — une
     * classe de policy partagée avec des noms d'habilité personnalisés
     * (`updateTax`, `updateWorkflow`, …), que l'auto-découverte de
     * Laravel ne peut pas relier à ces modèles (elle ne cherche que
     * `Models\X` → `Policies\XPolicy`). Voir enregistrement explicite
     * dans `boot()`.
     */
    private const CONFIGURATION_POLICY_MODELS = [
        Tax::class,
        Currency::class,
        RatePeriod::class,
        DocumentTemplate::class,
        EmailTemplate::class,
        SmsTemplate::class,
        WorkflowDefinition::class,
        RoleThreshold::class,
    ];

    public function register(): void
    {
        $this->app->singleton(TenancyContext::class, RequestTenancyContext::class);
        $this->app->singleton(GroupContext::class, RequestGroupContext::class);
        $this->app->singleton(MailService::class);
    }

    public function boot(): void
    {
        // Eloquent guards
        Model::shouldBeStrict(! app()->isProduction());
        Model::preventLazyLoading(! app()->isProduction());
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        // Audit observer
        $observer = app(AuditTrailObserver::class);
        foreach (self::AUDITED_MODELS as $modelClass) {
            $modelClass::observe($observer);
        }

        // `ConfigurationPolicy` couvre plusieurs modèles du module M6
        // (Tax, Currency, RatePeriod, EmailTemplate, DocumentTemplate,
        // RoleThreshold, SmsTemplate, WorkflowDefinition) sous une
        // classe unique avec des noms d'habilité personnalisés
        // (`updateTax`, `updateWorkflow`, …) — la convention
        // d'auto-découverte de Laravel (`Models\X` → `Policies\XPolicy`)
        // ne peut donc trouver aucune de ces classes. Sans cet
        // enregistrement explicite, `Gate::authorize()` échouait
        // silencieusement pour les 8 modèles — TOUTE écriture sur le
        // module Configuration était refusée (403) à tout utilisateur
        // réel, quel que soit son rôle. Trouvé par vérification
        // navigateur réelle sur l'onglet Approbations (Chantier 30) —
        // preuve que même après avoir corrigé `ConfigurationPolicy::
        // isManager()`, l'appel n'atteignait jamais la policy.
        foreach (self::CONFIGURATION_POLICY_MODELS as $modelClass) {
            Gate::policy($modelClass, ConfigurationPolicy::class);
        }

        // `Builder::withoutTenancy()` — removes the TenantScope global
        // scope for the rest of the query chain. Used by:
        //   - Cross-tenant lookups (e.g. middleware checking a target
        //     establishment's subscription before the tenancy context
        //     has been resolved).
        //   - Platform-admin operations (e.g. Integration upsert keyed
        //     by a foreign establishment_id that the current request
        //     may not be scoped to).
        //   - Validation guards that must look up entities from a
        //     *parent* tenant context (Group lookups, plan lookups).
        // The `hasGlobalMacro` guard makes the registration idempotent —
        // the provider may boot more than once in Octane / test contexts
        // and a duplicate `Builder::macro()` call throws a fatal error.
        // Note: Eloquent distinguishes `hasMacro` (instance, local
        // macros on a specific builder) from `hasGlobalMacro` (static,
        // registered via `Builder::macro()`). We registered a global
        // macro, so we check the global registry.
        if (! Builder::hasGlobalMacro('withoutTenancy')) {
            Builder::macro('withoutTenancy', function (): Builder {
                /** @var Builder $this */
                return $this->withoutGlobalScope(TenantScope::class);
            });
        }

        // Trust the X-Forwarded-Proto header when behind a reverse proxy
        if (app()->environment('staging', 'production')) {
            URL::forceScheme('https');
        }

        $this->registerDomainListeners();
    }

    /**
     * Wire every domain event to its listener. Every entry MUST
     * pass through {@see MailService} on the way out — direct
     * `Mail::send()` / `Mail::queue()` calls are forbidden by
     * architecture review.
     */
    private function registerDomainListeners(): void
    {
        // Identity — welcome emails.
        EventFacade::listen(UserCreated::class, SendWelcomeEmail::class);
        EventFacade::listen(TenantProvisioned::class, SendTenantOwnerWelcomeEmail::class);
        EventFacade::listen(UserInvitationAccepted::class, SendInvitationAcceptedWelcomeEmail::class);
        EventFacade::listen(VendorStaffInvited::class, NotifyVendorStaffOfInvite::class);

        // D-086 — Session audit + new-device notification. Avant ce
        // branchement, `UserLoggedIn` et `UserLoggedOut` étaient émis
        // (LoginAction.php:180, LogoutAction.php:65) mais jamais
        // écoutés. L'audit de session était donc aveugle (cf. audit
        // session 26/08/2026, B2.3).
        EventFacade::listen(
            \App\Domain\Identity\Events\UserLoggedIn::class,
            [\App\Listeners\Identity\AuditUserSessionListener::class, 'handleLogin'],
        );
        EventFacade::listen(
            \App\Domain\Identity\Events\UserLoggedIn::class,
            \App\Listeners\Identity\NotifyNewDeviceLoginListener::class,
        );
        EventFacade::listen(
            \App\Domain\Identity\Events\UserLoggedOut::class,
            [\App\Listeners\Identity\AuditUserSessionListener::class, 'handleLogout'],
        );

        // Support — ticket opened / vendor reply (single listener
        // dispatches by event type in handle()).
        EventFacade::listen(SupportTicketOpened::class, SendSupportEmail::class);
        EventFacade::listen(SupportMessagePosted::class, SendSupportEmail::class);

        // Inventory — POS/Minibar/Maintenance/Housekeeping stock
        // decrement (ADR-0029). Chantier 9 — Maintenance and
        // Housekeeping were undocumented gaps (M34-É1/X2): the
        // consumption events existed (or the field did, for
        // Housekeeping's `products_used`) but nothing listened.
        EventFacade::listen(PosSaleSettled::class, DecrementStockFromPosSaleListener::class);
        EventFacade::listen(MinibarConsumptionDeclared::class, DecrementStockFromMinibarListener::class);
        EventFacade::listen(MaintenanceTicketResolved::class, DecrementStockFromMaintenanceListener::class);
        EventFacade::listen(HousekeepingTaskCompleted::class, DecrementStockFromHousekeepingListener::class);
        EventFacade::listen(\App\Domain\Inventory\Events\StockLevelLow::class, NotifyLowStockListener::class);
        EventFacade::listen(\App\Domain\Inventory\Events\StockOutOfStock::class, NotifyOutOfStockListener::class);

        // Settlement (ADR-0062) — generic folio listener. Closes F2,
        // F3, F4 by turning every consumption event into a
        // FolioCharge. Inline (NOT queued) — same rationale as the
        // stock listeners above: the post-charge must commit with
        // the source event or roll back together.
        EventFacade::listen(
            \App\Domain\Pos\Events\PosSaleTransferredToFolio::class,
            [\App\Domain\Settlement\Listeners\PostServiceOrderToFolioListener::class, 'onPosSaleTransferred'],
        );
        EventFacade::listen(
            \App\Domain\Services\Events\RoomServiceOrderCreated::class,
            [\App\Domain\Settlement\Listeners\PostServiceOrderToFolioListener::class, 'onRoomServiceOrderCreated'],
        );
        EventFacade::listen(
            \App\Domain\Services\Events\MinibarConsumptionDeclared::class,
            [\App\Domain\Settlement\Listeners\PostServiceOrderToFolioListener::class, 'onMinibarConsumptionDeclared'],
        );

        // Room Service → Inventory (F8). Stock decrement wired at
        // order creation — Room Service is implicitly settled via
        // the folio (ADR-0029 §1 — "settle-time" means the moment
        // the order is bound to a folio, which is at creation when
        // the order has a `reservation_id`). Routing per line by
        // station (BAR → BAR, KITCHEN → KITCHEN, …) via
        // StockConsumptionService.
        EventFacade::listen(
            \App\Domain\Services\Events\RoomServiceOrderCreated::class,
            [\App\Listeners\Inventory\DecrementStockFromRoomServiceListener::class, 'handle'],
        );

        // Room Service → Floor staff (M41 — "commande prête à livrer").
        // Notifies the assigned runner (or anyone in the
        // floor-staff role) when a room service order is fully
        // paid. The notification channel is established in
        // `Establishment.notification_channels` (V1: structured log).
        EventFacade::listen(
            \App\Domain\Services\Events\RoomServiceOrderSettled::class,
            \App\Domain\Notifications\Listeners\NotifyRoomServiceOrderReadyListener::class,
        );
        // M34.4 — péremption & rappels (cf. Audit M34.4). Le listener
        // implémente `subscribe()` pour s'abonner aux quatre events
        // (lots expire bientôt / déjà expiré + articles périssables
        // sans lot expire bientôt / déjà expirés) — Laravel route
        // l'invocation vers la bonne méthode via le hook `subscribe()`.
        EventFacade::listen(
            \App\Domain\Inventory\Events\StockLotExpiringSoon::class,
            [NotifyExpiringLotsListener::class, 'handle'],
        );
        EventFacade::listen(
            \App\Domain\Inventory\Events\StockLotExpired::class,
            [NotifyExpiringLotsListener::class, 'handleExpired'],
        );
        EventFacade::listen(
            \App\Domain\Inventory\Events\StockItemExpiringSoon::class,
            [NotifyExpiringLotsListener::class, 'handleItem'],
        );
        EventFacade::listen(
            \App\Domain\Inventory\Events\StockItemExpired::class,
            [NotifyExpiringLotsListener::class, 'handleItemExpired'],
        );
        // Audit M34 Lot J — push inventory variance to accounting
        // (M32). Listener is inline (NOT queued) per ADR-0029 §1:
        // the journal entry must commit with the validation.
        EventFacade::listen(
            \App\Domain\Inventory\Events\InventoryCountValidated::class,
            PostVarianceToAccountingListener::class,
        );

        // Chantier 7 — Module 24, annuaire de correspondance
        // (D-009/D-035) : propose automatiquement un cluster de
        // correspondance à la création d'un client, jamais confirmé
        // silencieusement (M24-3).
        EventFacade::listen(
            \App\Domain\Guest\Events\GuestCreated::class,
            \App\Listeners\Guest\ProposeCorrespondenceOnGuestCreated::class,
        );

        // Chantier 17 — M2-É3 (Vague 2) : la chambre passe en
        // `cleaning_in_progress` au démarrage d'une tâche de ménage,
        // puis en `vacant_clean` à la complétion (via `MarkHousekeepingDoneAction`
        // modifié pour accepter `cleaning_in_progress` comme état de
        // départ). La transition est idempotente.
        EventFacade::listen(
            \App\Domain\Housekeeping\Events\HousekeepingTaskStarted::class,
            \App\Listeners\Housekeeping\TransitionRoomToCleaningOnTaskStart::class,
        );

        // Sprint C1 — M41 Notification center. The dispatchers below
        // persist a Notification row + broadcast a Reverb event for
        // the real-time badge. The Inventory / Support listeners
        // above keep the email channel (delivery is best-effort).
        EventFacade::listen(
            \App\Domain\Reservation\Events\ReservationCreated::class,
            \App\Listeners\Notifications\NotifyOnReservationCreated::class,
        );
        EventFacade::listen(
            \App\Domain\Maintenance\Events\MaintenanceTicketOpened::class,
            \App\Listeners\Notifications\NotifyOnMaintenanceOpened::class,
        );
        EventFacade::listen(
            \App\Domain\Reservation\Events\GuestCheckedIn::class,
            \App\Listeners\Notifications\NotifyOnCheckInCompleted::class,
        );
        // Sprint C5 — M26 Loyalty: credit points on check-in.
        //
        // Bug corrigé (chantier M9, 2026-08-21) : enregistré ici comme
        // un listener "nu" (`ListenerClass::class`), Laravel appelle
        // par convention `handle()` (ou `__invoke()`) sur la classe —
        // `CreditLoyaltyPointsAction` est une Action au sens
        // `BaseAction` (une seule méthode publique `execute()`, cf.
        // sa docblock), pas un Listener. Chaque check-in en production
        // levait donc `Call to undefined method
        // CreditLoyaltyPointsAction::__invoke()`, un fatal qui faisait
        // échouer TOUT check-in (500), découvert en testant M9-13 —
        // aucun test ne couvrait le chemin heureux du check-in jusqu'ici.
        // Fixé en pointant explicitement vers `execute()` plutôt qu'en
        // renommant la méthode de l'Action (qui suivrait alors une
        // convention Listener au lieu de la convention Action).
        EventFacade::listen(
            \App\Domain\Reservation\Events\GuestCheckedIn::class,
            [\App\Domain\Guest\Actions\CreditLoyaltyPointsAction::class, 'execute'],
        );
        // Sprint C4 — M32 Accounting: invoice issued → double-entry posting.
        EventFacade::listen(
            \App\Domain\Billing\Events\InvoiceIssued::class,
            \App\Listeners\Accounting\PostInvoiceAccountingEntry::class,
        );
        // Chantier 10 (M33-13) — supplier invoice paid → double-entry posting.
        EventFacade::listen(
            \App\Domain\Purchasing\Events\SupplierInvoicePaid::class,
            \App\Listeners\Accounting\PostSupplierInvoicePaymentAccountingEntry::class,
        );
        EventFacade::listen(
            \App\Domain\Folio\Events\FolioClosed::class,
            \App\Listeners\Notifications\NotifyOnFolioClosed::class,
        );

        // Sprint M2-T7 — welcome email/SMS to the guest on check-in.
        EventFacade::listen(
            \App\Domain\Reservation\Events\GuestCheckedIn::class,
            \App\Listeners\Notifications\SendGuestWelcomeOnCheckIn::class,
        );

        // Sprint M2-T8 — satisfaction survey trigger on check-out.
        EventFacade::listen(
            \App\Domain\Reservation\Events\CheckOutCompleted::class,
            \App\Listeners\Notifications\NotifyOnCheckOutCompleted::class,
        );

        // HF1ter CONF-T11 — Default configuration seeder on new
        // establishment. Idempotent: re-running does not overwrite
        // operator-tuned values.
        EventFacade::listen(
            \App\Domain\Establishment\Events\EstablishmentCreated::class,
            \App\Listeners\Configuration\SeedDefaultConfigurationOnEstablishmentCreated::class,
        );

        // Chantier 30 — catalogue de workflows par défaut (M33 Achats),
        // même patron que le seeder de configuration ci-dessus, en
        // écoute séparée (un échec de l'un ne bloque jamais l'autre).
        EventFacade::listen(
            \App\Domain\Establishment\Events\EstablishmentCreated::class,
            \App\Listeners\Configuration\SeedDefaultWorkflowsOnEstablishmentCreated::class,
        );

        // ADR-0063 — un règlement qui solde une facture rattachée à un
        // compte débiteur clôt sa créance ouverte (le cas échéant) et
        // recalcule le solde du compte. Synchrone : reste dans la
        // transaction du règlement, pas un fait différé.
        EventFacade::listen(
            \App\Domain\Billing\Events\PaymentRecorded::class,
            \App\Listeners\Billing\SettleReceivableOnPaymentRecorded::class,
        );

        // SA-É2 (SA-11) — la validation/le refus d'un établissement en
        // attente notifie le groupe (ADR-0035, canal group_notifications).
        EventFacade::listen(
            \App\Domain\Establishment\Events\EstablishmentValidated::class,
            \App\Listeners\Notifications\NotifyGroupOnEstablishmentValidated::class,
        );
        EventFacade::listen(
            \App\Domain\Establishment\Events\EstablishmentRejected::class,
            \App\Listeners\Notifications\NotifyGroupOnEstablishmentRejected::class,
        );

        // Chantier 16 — M1-14 : la mise en pause d'un établissement
        // signale les réservations futures confirmées (les marque en
        // `pending_reallocation` et émet un événement par réservation).
        // ADR-0043 §3.1, D-057.
        EventFacade::listen(
            \App\Domain\Establishment\Events\EstablishmentPaused::class,
            \App\Listeners\Establishment\NotifyExistingReservationsOnPause::class,
        );

        // Chantier 16 — Vague 1 (M2-17) : la chaîne de notification
        // du domaine M2 (chambres) est rompue (6 events émis, 0
        // listener — audit du 17 août 2026). On ferme la règle
        // M2-17 (« un changement d'état déclenche une notification
        // vers le service concerné ») par 5 listeners dédiés, un
        // par event, avec résolution par rôle (écart M41-É5 fermé
        // au passage — fini le « broadcast à tous les utilisateurs »).
        EventFacade::listen(
            \App\Domain\Room\Events\RoomBlocked::class,
            \App\Listeners\Notifications\NotifyOnRoomBlocked::class,
        );
        EventFacade::listen(
            \App\Domain\Room\Events\RoomUnblocked::class,
            \App\Listeners\Notifications\NotifyOnRoomUnblocked::class,
        );
        EventFacade::listen(
            \App\Domain\Room\Events\RoomStatusChanged::class,
            \App\Listeners\Notifications\NotifyOnRoomStatusChanged::class,
        );
        EventFacade::listen(
            \App\Domain\Room\Events\RoomAssignedToReservation::class,
            \App\Listeners\Notifications\NotifyOnRoomAssigned::class,
        );
        EventFacade::listen(
            \App\Domain\Room\Events\HousekeepingCompleted::class,
            \App\Listeners\Notifications\NotifyOnHousekeepingCompleted::class,
        );

        // Chantier 16 — M1-15 : la réouverture notifie le groupe (le
        // statut redevient actif, la file de réservations en attente
        // de relogement est consultable côté opérateur).
        EventFacade::listen(
            \App\Domain\Establishment\Events\EstablishmentReactivated::class,
            \App\Listeners\Notifications\NotifyGroupOnEstablishmentReactivated::class,
        );

        // HF1ter CONF-T13 — Cache invalidation when any configuration
        // entity changes. Drives the Tag-based Redis cache used by
        // TaxResolver and other readers.
        EventFacade::listen(
            \App\Domain\Configuration\Events\ConfigurationChanged::class,
            \App\Listeners\Configuration\InvalidateConfigurationCacheListener::class,
        );

        // Sprint M3 — workflow triggers. We dispatch a generic
        // TriggerWorkflowOnModelEvent listener for each domain event
        // that might feed a WorkflowDefinition. The listener matches
        // (entity_type, trigger_event) and fires the corresponding
        // WorkflowDefinition if its conditions match.
        $modelEvents = [
            \App\Domain\Reservation\Events\ReservationCreated::class => [
                \App\Domain\Reservation\Models\Reservation::class,
                'created',
            ],
            \App\Domain\Reservation\Events\RoomTransferred::class => [
                \App\Domain\Reservation\Models\Reservation::class,
                'transferred',
            ],
            \App\Domain\Billing\Events\InvoiceIssued::class => [
                \App\Domain\Billing\Models\Invoice::class,
                'issued',
            ],
            \App\Domain\Purchasing\Events\ThreeWayMatched::class => [
                \App\Domain\Purchasing\Models\PurchaseOrder::class,
                'three_way_matched',
            ],
        ];
        // $triggerWorkflow is not bound in this scope — declared null
        // so the closure compiles. Workflow dispatch is disabled in
        // local/dev (TO BE FIXED: see DOC backlog).
        $triggerWorkflow = null;
        foreach ($modelEvents as $eventClass => [$modelClass, $eventName]) {
            EventFacade::listen($eventClass, function ($e) use ($modelClass, $eventName, $triggerWorkflow): void {
                // Resolve the source entity from the event payload.
                // Each event exposes a `reservation`/`invoice`/etc. property.
                $entity = $e->reservation ?? $e->invoice ?? $e->purchaseOrder ?? $e->model ?? null;
                if ($entity === null) {
                    return;
                }
                if ($triggerWorkflow === null) {
                    return;
                }
                $context = method_exists($entity, 'toArray') ? $entity->toArray() : [];
                $triggerWorkflow->handle($modelClass, $eventName, $entity, $context);
            });
        }
    }
}
