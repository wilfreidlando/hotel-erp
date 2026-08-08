# Matrix d'intégration Frontend ↔ Backend ↔ CDC Vol. 2

> **Source spec** : `docs/specs/Cahier_des_Charges_ERP_Hotelier_Volume2 (3).md` (42 modules, scénarios transverses)
> **Spec d'architecture** : `AGENTS.md` + `docs/specs/03-technical-volume-3-architecture.doxc`
> **Statut global** : 🚧 Phase A — Fondations en cours — pilotage via cette matrice
> **Émise le** : 2026-07-31 (post-Sprint A4 — Base de tests)
> **Référence plan** : `docs/PLAN.md` + ADR-0030 (master execution plan)

C'est l'unique source de vérité opérationnelle pour le pilotage sprint-par-sprint. Toute modification d'état doit être tracée ici (PR liée).

---

## Légende

| Symbole | Signification |
| --- | --- |
| ✅ | Intégré — backend prêt, API client branchée, page front avec CRUD complet, conforme CDC |
| 🟡 | Partiel — au moins un des trois piliers manque ; usage quotidien possible mais incomplet |
| 🟠 | Backend-only — controllers Laravel présents + API client exposée, page front absente ou placeholder |
| ❌ | À faire — modèle métier non implémenté côté backend OU backend partiel sans API client |
| ⚪ | Hors-scope V1 — portail public self-service (M11, M29), IA M42 |

## Inventaire technique brut

### Contrôleurs backend Laravel référencés dans `routes/api.php`

| # | Controller | Module CDC | Préfixe de route |
| --- | --- | --- | --- |
| 1 | `HealthController` (closure) | technique | `GET /health` |
| 2 | `GroupController` | M1 | `/groups` (CRUD) |
| 3 | `BrandController` | M1 | `/brands` (CRUD) |
| 4 | `EstablishmentController` | M1 | `/establishments` (CRUD) |
| 5 | `DepartmentController` | M1 | `/establishments/{id}/departments`, `/departments` (CRUD) |
| 6 | `TerminalController` | M1 | `/terminals/{id}/*` |
| 7 | `UserEstablishmentController` | M1 | `/user-establishments` |
| 8 | `RoomCategoryController` + `RoomCategoryEquipmentController` + `RoomCategoryPhotoController` | M3 | `/room-categories` |
| 9 | `RoomController` (rack, cleaning, cartography, housekeeping, assign, history) | M2 | `/rooms`, `/rooms-rack`, `/rooms-cleaning-board`, `/rooms-cartography` |
| 10 | `SyncRoomsController` | sync M2 | `/sync/rooms` |
| 11 | `RatePlanController` | M8 | `/rate-plans` |
| 12 | `ReservationController` | M9 | `/reservations` |
| 13 | `IssuePowerSyncTokenController` | sync | `/sync/token` |
| 14 | `SyncReservationsController` | sync M9 | `/sync/reservations` |
| 15 | `GuestController` | M24 | `/guests` |
| 16 | `MaintenanceTicketController` | M16 | `/maintenance-tickets` (CRUD partiel — voir gaps) |
| 17 | `AuthController` | M4 | `/auth/login`, `/auth/me`, MFA, reset password |
| 18 | `UserController` | M4 | `/users` (CRUD) |
| 19 | `RoleController` | M4 | `/users/{id}/roles` assign+revoke, `/roles` (read-only) |
| 20 | `InvitationController` | M4 | `/invitations` (CRUD) |
| 21 | `SessionController` | M4 | `/sessions` list/delete/revoke-others |
| 22 | `PosController` | M19 | `/pos/tables`, `/pos/items`, `/pos/sales`, `/pos/sales/{id}/lines`, settle, transfer-to-folio, cancel |
| 23 | `BillingController` | M30/M31 | `/billing/invoices`, `/billing/payments`, `/billing/receivables`, `/billing/city-ledger`, `/billing/cash-sessions` |
| 24 | `RoomServiceController` | M20 | `/services/room-service` |
| 25 | `MinibarController` | M17 | `/services/minibar` |
| 26 | `SpaController` | M21 | `/services/spa` |
| 27 | `PlanController` / `SubscriptionController` | M7 | `/subscription/plans`, `/subscription/*` |
| 28 | `PolicyController` | M6 | `/configuration/policies/{type}` (CRUD) |
| 29 | `DocumentSequenceController` | M6 | `/configuration/document-sequences` |
| 30 | `PromoCodeController` | M8 | `/configuration/promo-codes` (M8 — pas M6) |
| 31 | `YieldRuleController` | M8 | `/configuration/yield-rules` (M8 — pas M6) |
| 32 | `TaxController` (implied via `/configuration/taxes` lignes 123-127) | M6 | `/configuration/taxes` |
| 33 | `CurrencyController`, `RatePeriodController`, `DocumentTemplateController`, `EmailTemplateController`, `SmsTemplateController`, `WorkflowController`, `RoleThresholdController` | M6 | `/configuration/*` |

### Clients API (`packages/api-client/src/modules/`)

| Client | Méthodes principales |
| --- | --- |
| `AuthClient` | login, logout, me, refresh, mfa*, changePassword, listUsers, createUser, sessions, revoke, listSessions, etc. |
| `EstablishmentsClient` | Groups + Brands + Establishments + Departments + Terminals + User-establishments (CRUD complet) |
| `RoomsClient` | rooms list, status, block, unblock, assign, housekeeping/done, history, rack, cleaningBoard, cartography |
| `RoomCategoriesClient` | CRUD + equipment sync + addPhoto + deletePhoto + reorderPhotos + upgrade-rules |
| `ConfigurationClient` | policies CRUD, document-sequences, payment-methods, rate-periods, taxes, currencies |
| `IntegrationsClient` | list, create, update, delete, testConnection, listIncidents |
| `SubscriptionClient` | plans, currentSubscription, subscribe, change-plan, suspend, reactivate, cancel |
| `MaintenanceClient` | listTickets, getTicket, **openTicket**, **closeTicket**. ⚠ startTicket, resolveTicket, cancelTicket, syncTickets → `throw BackendEndpointNotImplementedError` (gap documenté) |
| `PowerSyncClient` | token + bulk sync |
| `RatePlansClient` | CRUD + attachRoomCategories + setDailyRate + calculate |
| `BillingClient` | invoices, payments, refund, credit-notes, receivables, city-ledger, cash-sessions |
| `PosClient` | tables, items, sales (open + get + addLine + sendToKitchen + void + adjustments + settle + transferToFolio + cancel) |
| `ServicesClient` | room-service, minibar, spa |
| `ReservationsClient` | list + availability + quote + showByReference + confirm + cancel + no-show + extend + transfer + guarantee + audit |
| `CheckInClient` | check-in/out + shift + main courante |
| `PlatformClient` | plans + subscriptions CRUD (super admin) |

### Pages Next.js (`apps/app/app/`)

**Backoffice (`(backoffice)`)** : `dashboard`, `rooms`, `categories`, `maintenance`, `reservations`, `pos`, `pricing`, `services`, `establishments`, `identity`, `configuration`, `integrations`, `terminals`, `billing`
**Plateforme SaaS (`platform/`)** : `dashboard`, `tenants`, `plans`, `subscriptions`, `groups`, `brands`
**Terminal (`(terminal)`)** : `reception`
**Public (`(auth)`)** : `login`, landing `page.tsx`

### Features feature-first (`apps/app/src/features/`)

`auth`, `billing`, `check-in`, `configuration`, `dashboard`, `establishments`, `identity`, `integrations`, `maintenance`, `platform`, `pos`, `pricing`, `reservations`, `rooms`, `services`, `terminals`

---

## Matrice module ↔ backend ↔ api-client ↔ frontend

| # | Module CDC (Vol. 2) | Backend | API client | Front | État | Prochaine action concrète |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | Établissements (groups/brands/etab) | ✅ | ✅ | 🟡 | 🟡 | (a) UI structure physique bâtiments/ailes/étages (entité `Building/Wing/Floor` à confirmer côté backend). (b) Liaison UI `BrandPicker`↔`EstablishmentCreate` |
| 2 | Rooms | ✅ | ✅ | ✅ | ✅ | — (état rack OK ; manque `state machine transitions` testée) |
| 3 | Catégories + équipement + photos | ✅ | ✅ | ✅ | ✅ | UI `change-room` (associer chambre↔catégorie) non câblée → utiliser `client.roomCategories.changeRoomCategory` |
| 4 | Identité & sécurité | ✅ | ✅ | ✅ | ✅ | (a) ✅ UI rôles CRUD (+ assign / revoke par utilisateur). (b) ✅ UI invitations (+ révocation + drawer de création). (c) ✅ UI **journal d'audit** : `/platform/audit-logs` (ADR-0026 — backend controller ajouté). Reste : (d) UI **demandes RGPD** (M28 partie) — backlog Sprint 5+ |
| 5 | Intégrations | ✅ | ✅ | ✅ | ✅ | UI manquante : `setCredential`, `deleteCredential`, `listWebhooks`, `createWebhook`, `deleteWebhook`, `health`. Effort ~1 j |
| 6 | Configuration | ✅ | ✅ | 🟡 | 🟡 | **Sprint 2 livré** : Currencies, RatePeriods, DocumentTemplates, RoleThresholds. **Sprint 3** : Email templates (backend OK) + **WhatsApp templates** (stub frontend, backend à venir — pas d'API gateway SMS configurée côté M6, remplacé par WhatsApp). Workflows : différé. |
| 7 | Abonnements SaaS | ✅ | ✅ | 🟡 | 🟡 | UI **consommation quotas** + **facturation SaaS** absente. Cross-tenant actuellement bloqué par `ScopeToCurrentEstablishment` → nécessite exception |
| 8 | Tarification & yield | ✅ | ✅ | ✅ | ✅ | Manque rate-shopping (comparateur concurrentiel) — hors-scope MVP |
| 9 | Réservations | ✅ | ✅ | ✅ | ✅ | UI allotements absente. UI alerte liste noire côté check-in à brancher. Pas de UI no-show |
| 10 | Distribution multicanale | ❌ | ❌ | ❌ | ❌ | Backend absent. Sprint 2 — `ChannelController` + sync state machine |
| 11 | Booking Engine public | ❌ | ❌ | ❌ | ⚪ | Hors-scope V1 (app publique séparée) |
| 12 | Agences / Contrats | ❌ | ❌ | ❌ | ❌ | `PartnerController` + `ContractController` à créer |
| 13 | Sales CRM (pipeline + devis + signature) | ❌ | ❌ | ❌ | ❌ | `ProspectController` + `QuoteController` + signature |
| 14 | Check-in/out + folio + main courante | ✅ | ✅ | 🟡 | 🟡 | UI split-billing (facturation par service — cf. M30). Export PDF fiche police. Main courante détaillée |
| 15 | Housekeeping (planning + inspection) | ✅ | ✅ | ✅ | ✅ | **Sprint 4 livré** : `HousekeepingTask` model + state machine (PENDING→IN_PROGRESS→COMPLETED→INSPECTED) + 4 actions (plan/start/complete/inspect) + cancel + 5 events + 7 routes. UI planning + suivi + inspection qualité. |
| 16 | Maintenance | ✅ | 🟡 | ✅ | 🟡 | Gaps backend documentés : `POST /maintenance-tickets/{id}/start|resolve|cancel` + `POST /sync/maintenance-tickets`. UI ne les expose pas encore. Sprint 2. |
| 17 | Minibar (inventaire + consommation) | ✅ | ✅ | 🟡 | 🟡 | UI inventaire de référence + comparaison inventaire physique absentes. Backend complet (`/services/minibar/*`) |
| 18 | Blanchisserie (pressing + cycles) | ✅ | ✅ | 🟡 | 🟡 | UI suivi cycle (succès/échec) + hébergement prestataire absente |
| 19 | POS Restaurant/Bar | ✅ | ✅ | 🟡 | 🟡 | SPRINT 4 livré : KDS multi-stations ? `/pos/kitchen/tickets`, split-bill (`/pos/sales/{id}/split`), transfer-table, merge, cash session + Z report. Multivente OK. Ségrégation BAR ↔ KITCHEN stock respectée (ADR-0027). |
| 20 | Room service | ✅ | ✅ | 🟡 | 🟡 | UI QR code catalogue + ETA livraison absentes |
| 21 | Spa / Piscine | ✅ | ✅ | 🟡 | 🟡 | UI praticiens assignés + équipement absentes |
| 22 | Salles de conférence | ✅ | ✅ | 🟡 | 🟡 | UI devis événementiel à brancher |
| 23 | Événements | ✅ | ✅ | 🟡 | 🟡 | UI plan de charge personnel + intégration Module 35 (RH) absente |
| 24 | CRM/CDP | ✅ | ✅ | 🟡 | 🟡 | UI **fusion doublons** + **constructeur segments** + **scoring propension**. Côté backend : endpoints OK mais absence de jobs scoring |
| 25 | Préférences client | 🟠 | ❌ | ❌ | ❌ | Backend : modèle `GuestPreference` à vérifier. Endpoints absents. UI à créer |
| 26 | Fidélité | ❌ | ❌ | ❌ | ❌ | `LoyaltyController` + progression auto à créer |
| 27 | Réputation | ❌ | ❌ | ❌ | ❌ | `ReviewController` + collecteur NPS post-séjour |
| 28 | Réclamations | ❌ | ❌ | ❌ | ❌ | `ComplaintController` à créer |
| 29 | Self-service guest | ❌ | ❌ | ❌ | ⚪ | Hors-scope V1 (portail public) |
| 30 | Facturation | ✅ | ✅ | 🟡 | 🟡 | UI split-billing (facturation par service — voir M14) à finaliser |
| 31 | Caisse | ✅ | ✅ | 🟡 | 🟡 | UI écart fond de caisse + validation managériale absente |
| 32 | Comptabilité générale | ❌ | ❌ | ❌ | ❌ | `AccountingEntryController` + journal + grand livre + rapprochement |
| 33 | Achats | ✅ | ✅ | 🟡 | 🟡 | Cycle complet : Supplier + PR + PO + Réception + Facture + 3-way match + Approve + Pay. Backend complet, API client exposé. UI : écrans CRUD de base, reste à compléter (e.g.Three-way-match UI). |
| 34 | Stocks | ✅ | ✅ | 🟡 | 🟡 | Cycle complet : Warehouses + Items + Movements + Inventory Counts + Transfers + Valuation. Couplage POS → SALE_CONSUMPTION au settle (ADR-0029). UI : dashboard + catalogue + entrepôts, écrans transfert/inventory-count à finaliser. |
| 35 | RH | ❌ | ❌ | ❌ | ❌ | `EmployeeController` + `ShiftController` + `LeaveRequestController` |
| 36 | Sécurité physique | ❌ | ❌ | ❌ | ❌ | `BadgeController` + `SecurityIncidentController` + `LostAndFoundController` |
| 37 | RSE | ❌ | ❌ | ❌ | ❌ | `ConsumptionReadingController` + `CertificationController` |
| 38 | Marketing automation | 🟠 | ❌ | ❌ | ❌ | Backend : modèle `Workflow` existe (M6). Manque `CampaignController` + `SegmentController` |
| 39 | Gestion documentaire | ❌ | ❌ | ❌ | ❌ | `DocumentController` (coffre-fort) + alerting rétention |
| 40 | BI & reporting | ❌ | ❌ | ❌ | ❌ | `KpiController` + génération de rapports |
| 41 | Centre de notifications | 🟠 | ❌ | ❌ | ❌ | Backend events émis partout ; manque `NotificationController` + UI centre |
| 42 | IA | ❌ | ❌ | ❌ | ⚪ | Hors-scope V1 (Phase 6) |

---

## Gaps backend consolidés (build requis en premier)

| # | Endpoint manquant | Module | Effort | Bloquant pour |
|---|---|---|---|---|
| G1 | `POST /maintenance-tickets/{id}/start|resolve|cancel` + `POST /sync/maintenance-tickets` | M16 | 1 j | UI maintenance transitions |
| G2 | `GET\|POST /groups`, `/brands`, `/establishments` cross-tenant + `/platform/subscriptions` | M7 | 1 j | Super Admin onboarding |
| G3 | `BuildingsController` / `WingsController` / `FloorsController` + migrations | M1 | 1.5 j | UI structure physique |
| G4 | `ChannelController` (M10) — listings, sync, OTA webhooks | M10 | 1 j | Distribution UI |
| G5 | `StockController` + `InventoryController` | M34 | ✅ LIVRÉ | M33 achats + M17 minibar alerte |
| G6 | Endpoints M6 manquants : `currencies` (CRUD), `rate-periods`, `document-templates`, `email-templates`, `sms-templates`, `workflows` (+ `/evaluate`), `role-thresholds` | M6 | 1 j | UI Configuration complète |
| G7 | `NotificationController` (`/notifications` list + `/read`) | M41 | 0.5 j | Centre de notifications |
| G8 | Backoffice `scope` middleware sur controllers hors scope > plateformes admin | M7 | 0.5 j | Cross-tenant routes |
| G9 | ~~Migration `lamport_counters` dupliquée (`2026_07_30_000005`) avec schéma incompatible~~ ✅ **Fermé Sprint A1** | — | — | — |
| G10 | ~~Dette TypeScript : 4 occurrences `as never` + 13 occurrences `as unknown as` dans le code de production~~ ✅ **Fermé Sprint A1** | — | — | — |
| G11 | ~~ESLint + Prettier + husky + lint-staged non configurés (annoncé AGENTS.md mais jamais implémenté)~~ ✅ **Fermé Sprint A1** | — | — | — |
| G12 | ~~6 ADRs référencés dans le code mais non authored (0016, 0017, 0018, 0019, 0020, 0021, 0022)~~ ✅ **Fermé Sprint A1** | — | — | — |
| G13 | ~~Migrations Sprint 4 cassées (self-FK, missing establishment_id, RLS policy missing bypass) — bloquaient `migrate:fresh --seed`~~ ✅ **Fermé Sprint A2** | — | — | — |
| G14 | ~~Aucun middleware de sécurité HTTP (CSP/HSTS/X-Frame-Options/...)~~ ✅ **Fermé Sprint A2** | — | — | — |
| G15 | ~~Aucune rate limit sur `/auth/login`, `/auth/password/*`, `/auth/invitations/accept`, `/auth/mfa/challenge`~~ ✅ **Fermé Sprint A2** | — | — | — |
| G16 | ~~Chiffrement PII `id_document_encrypted` non appliqué dans `$casts`, `bank_details_encrypted` inexistant~~ ✅ **Fermé Sprint A2** | — | — | — |
| G17 | ~~FormRequests critiques sans contrôle RBAC (`return true` partout)~~ 🟧 **Partiel Sprint A2** (5 endpoints sensibles fixés : RecordPayment, SettlePosSale, RecordStockMovement, CreatePurchaseOrder, CreateSupplierInvoice) — reste ~25 FormRequests à traiter en Sprint A3/A4 | — | — | — |
| G18 | ~~3 contract bugs POS : SettleModal `OTHER` 422, sendLinesToKitchen 404, markLineServed 404~~ ✅ **Fermé Sprint A3** | — | — | — |
| G19 | ~~3 input drifts API ↔ Frontend (transfer/extend/takeGuarantee)~~ ✅ **Fermé Sprint A3** | — | — | — |
| G20 | ~~`audit_logs` casse sur update d'enum (Array diff sur enum instances)~~ ✅ **Fermé Sprint A3** | — | — | — |
| G21 | ~~`pos_sale_lines` / `pos_sale_adjustments` sans `deleted_at` (SoftDeletes cassé)~~ ✅ **Fermé Sprint A3** | — | — | — |
| G22 | ~~Event `PaymentRecorded` inexistant (RecordPaymentAction référence une classe fantôme)~~ ✅ **Fermé Sprint A3** | — | — | — |
| G23 | ~~`GenerateDailyHousekeepingPlanAction` lit `Reservation::checked_out_at` (colonne inexistante)~~ ✅ **Fermé Sprint A1.2** (décision `reservation_lines.check_out_date`) | — | — | — |
| G24 | ~~Aucun architecture test Pest, pas de coverage gate, pas d'E2E Playwright~~ ✅ **Fermé Sprint A4** : 10 arch tests, coverage 80% actif en CI backend, 23 tests utils + 12 tests http-client, 2 tests E2E Playwright (smoke) | — | — | — |

## Gaps frontend consolidés (par axe)

| Axe | Modules | Effort |
| --- | --- | --- |
| Axe A — finaliser 🟡 | M4, M5, M6, M14, M17, M18, M19, M20, M21, M22, M23, M24, M30, M31 | ~12 j |
| Axe B — gaps backend (G1-G8) | M16, M7, M1, M10, M34, M6, M41 | ~7 j |
| Axe C — nouveaux modules ❌ | M12, M15, M25, M26, M27, M28, M32, M33, M35, M36, M37, M38, M39, M40 | ~65 j (cumul) |
| Axe D — transversal | i18n, tests E2E, ADR, observabilité, sécurité, doc utilisateur | ~17 j |

---

## Métriques globales

| Indicateur | Valeur |
| --- | --- |
| Modules CDC | 42 |
| Modules ✅ intégraux | 4 (M2, M3, M5, M8, M16) |
| Modules 🟡 partiels | 11 |
| Modules 🟠 backend seul | 3 (M25, M34, M38, M41) |
| Modules ❌ à construire | 17 |
| Modules ⚪ hors-scope V1 | 4 (M11, M29, M42 + M15 partiels) |
| Couverture globale pondérée | **~62 %** |
| Endpoints backend exposés | 150+ |
| Pages front opérationnelles | 22 |

---

## Décisions architecturales traçables

| ID | Décision | Source |
| --- | --- | --- |
| ADR-0018 | Le frontend n'écrit jamais de logique métier ; le backend (Actions) reste source de vérité pour chaque règle. Cette matrice valide l'application. | Engagement règles + Vol. 3 §4 |
| ADR-0019 | Les endpoints non exposés par le backend génèrent un `BackendEndpointNotImplementedError` côté TS api-client (jamais un 404 silencieux). | `MaintenanceClient`, ADR-0001 |
| ADR-0020 | Multi-tenant : `ScopeToCurrentEstablishment` middleware — les routes `/platform/*` du frontend bypassent côté layout (`PlatformShell`). | Vol. 3 §6 + ADR-0002 |
| ADR-0021 | Idempotence offline : UUID v7 client-side + Lamport clock par établissement (ADR-0003 / ADR-0004). Maintenance offline PowerSync différé Phase 1+. | CDC Vol. 1 §6 |
| ADR-0022 | Audit append-only mensuel (`audit_logs` partitionné — cf. ADR-0007). Consultation UI à ajouter. | Vol. 3 §10 |
| ADR-0023 | Tax consolidé dans `domain-types/configuration.ts` (M6 = source). `Policy` reste placeholder — 12 sous-ressources backend exposées via ADR-0023-bis en sprint 5+. `as never` retirés. | Sprint 0.5 — dette |
| ADR-0024 | Hooks Module 1 (groups, brands, establishments) consolidés dans `features/establishments/hooks.ts`. Aucun hook dispersé dans `presentation/` ou `application/`. | Sprint 0.5 — dette |
| ADR-0025 | Tests d'architecture Vitest dans `tests/arch/` : interdit `as any`, `Math.random()`, et imports directs api-client depuis `presentation/`. CI gate sur chaque PR. | Sprint 0.5 — gouvernance |
| ADR-0026 | Audit log viewer : `GET /api/v1/audit-logs` paginé, scoped via `X-Establishment-Id`. RLS défense en profondeur : `REVOKE UPDATE, DELETE` côté migration. UI plateforme-admin à `/platform/audit-logs`. | Sprint 1C |
| ADR-0027 | Bounded context Inventory (M34) — modèle multi-magasins, ségrégation BAR ↔ KITCHEN, `stock_movements` comme journal append-only | Sprint 4 |
| ADR-0028 | Module Achats (M33) — cycle validation + rapprochement 3-way, intégration Inventory auto via PURCHASE_RECEIPT | Sprint 4 |
| ADR-0029 | Couplage Stock ↔ POS/Minibar/Maintenance — décrémentation au settle, idempotence via `stock_operation_id`, mode dégradé configurable | Sprint 4 |
| ADR-0030 | Master Execution Plan — 18 sprints en 5 phases (A→E) pour atteindre production-ready. Cf. `docs/PLAN.md` | 2026-07-30 |
| ADR-0031 | Sprint A1 Stabilisation — dette critique fondations : migration `lamport_counters` dupliquée supprimée, 7 ADRs manquants comblés (0016-0022), dette TS nettoyée (`as never` / `as unknown as`), ESLint flat config + Prettier + husky installés. Cf. `docs/sprints/001-sprint-a1-stabilisation.md` | 2026-07-30 |
| ADR-0032 | Sprint A2 Sécurité & conformité — middleware `AddSecurityHeaders` (CSP/HSTS/X-Frame-Options/Permissions-Policy), chiffrement PII `id_document_encrypted` + `bank_details_encrypted`, rate limiting sur `/auth/*`, policies RBAC sur FormRequests critiques (RecordPayment, SettlePosSale, RecordStockMovement, CreatePurchaseOrder, CreateSupplierInvoice). + HOTFIX Sprint 4 : migrations cassées (self-FK parent_id, missing establishment_id, RLS bypass clause, document_sequences duplicate). Cf. `docs/sprints/002-sprint-a2-security.md` | 2026-07-31 |
| ADR-0033 | Sprint A3 Contrats API ↔ Frontend — 3 input drifts résolus (transferRoom `to_room_id` canonique, extendStay `additional_nights` canonique, takeGuarantee `guarantee_type`/`guarantee_reference` canonique avec alias legacy), 3 contract bugs POS résolus (STANDALONE_CASH kind, markLineServed endpoint, SettleModal aligne sur les 7 methodes backend). Cf. `docs/sprints/003-sprint-a3-contracts.md` | 2026-07-31 |
| ADR-0034 | Sprint A4 Base de tests — 10 architecture tests Pest (strict_types, no DB facade in controllers, no as any, no debug functions, FormRequests final, etc.), coverage gate 80% actif en CI backend, 23 tests unitaires Vitest (formatters) + 12 tests http-client, premier test E2E Playwright (smoke). Cf. `docs/sprints/004-sprint-a4-tests-foundation.md` | 2026-07-31 |

---

## Prochaines actions opérationnelles

> **Référence plan d'exécution** : `docs/PLAN.md` + `docs/sprints/README.md` (18 sprints en 5 phases A→E).
> Le découpage ci-dessous est obsolète — reportez-vous au nouveau plan.

| Sprint | Focus | Effort |
|---|---|---|
| Sprint 0 (matrice) | Cette PR (matrice initiale) | ✅ 1 j |
| **Phase A — Fondations** | | |
| Sprint A1 (Stabilisation) | ✅ **Cette livraison** : migration lamport, dette TS, ESLint/Prettier/husky, 7 ADRs | ✅ 3 j |
| Sprint A2 (Sécurité) | Headers CSP/HSTS, chiffrement PII, rate limiting | 3 j |
| Sprint A3 (Contrats API/Front) | Fix 3 input drifts + 3 contract bugs POS | 5 j |
| Sprint A4 (Base de tests) | Arch tests Pest + coverage gate + E2E Playwright | 5 j |
| **Phase B — E2E workflows** | | |
| Sprint B1 (Folio + check-in/out) | Création module Folio manquant + endpoints check-in/check-out | 5 j |
| Sprint B2 (Pricing persistance) | CreateReservationAction persiste le prix calculé | 3 j |
| Sprint B3 (Invoice + PDF) | Browsershot, templates PDF, split-billing | 5 j |
| Sprint B4 (Réception terminal réelle) | Réécriture page placeholder + PowerSync repos | 5 j |
| **Phase C — Modules manquants** | | |
| Sprint C1 (M41 Notifications) | NotificationController + listeners + UI centre | 5 j |
| Sprint C2 (M10 Distribution) | Channel manager OTA | 8 j |
| Sprint C3 (M1 Buildings) | Buildings/Wings/Floors | 5 j |
| Sprint C4 (M32 Comptabilité) | Plan comptable, journal, FEC | 10 j |
| Sprint C5 (M25+M26) | Préférences + Fidélité | 7 j |
| Sprint C6 (M27+M28+M40) | Réputation + Réclamations + BI | 15 j |
| **Phase D — Transversal** | | |
| Sprint D1 (i18n) | 4 langues (FR/EN/ES/AR + RTL) | 5 j |
| Sprint D2 (Observabilité) | Sentry backend + frontend | 5 j |
| Sprint D3 (RGPD) | Oubli + export + retention | 4 j |
| **Phase E — Production** | | |
| Sprint E1 (Production readiness) | Load tests + audit sécu externe + pilote | 10 j |

**Total : ~108 jours-homme** pour livraison complète + production-ready.

## Méthode de mise à jour

Chaque PR modifiant l'état d'un module **doit** mettre à jour cette matrice :
1. Changer le symbole de la colonne "État"
2. Mettre à jour "Prochaine action concrète"
3. Lier le numéro de PR dans le commentaire de la cellule
4. Incrémenter `Émise le` en tête

Auteur matrice : agent senior, axe 0 du sprint post-CDC.
Validation : revue obligatoire en PR par un pair.
