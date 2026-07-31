# HOTFIX-CHECKLIST — 10 bugs / manques critiques bloquants

> **Date** : 2026-07-30
> **Source** : audit complet backend + frontend + E2E (cf. `docs/PLAN.md` section 3)
> **Objectif** : lister exhaustivement les findings qui bloquent la production, avec description, impact, fichiers concernés, fix proposé, et sprint d'appartenance.
> **Mise à jour** : à chaque sprint qui ferme un finding.

---

## Légende

- 🔴 **Bloquant production** : ne doit PAS aller en production avant correction.
- 🟠 **Bloquant démo client** : ne doit PAS être montré à un prospect.
- 🟡 **Important** : à corriger dans les 30 jours.
- ⚪ **Cosmétique** : peut attendre.

Statut : ⬜ Ouvert | 🟧 En cours | ✅ Fermé

---

## C1. 🔴 Pas d'agrégat `Folio` — workflows M14, M30 cassés

**Description** : Aucun modèle `Folio`, aucune migration `folios`, aucun controller. Toutes les colonnes `folio_id` (sur `invoices`, `payments`, `pos_sales`, `reservations`, `spa_bookings`, `service_orders`, `minibar_consumptions`) pointent vers du vide.

**Impact** :
- Aucun check-in possible (impossible d'ouvrir un folio)
- Aucun check-out possible (impossible de fermer un folio et facturer)
- `RecordPaymentAction` exige `folio_id` ou `invoice_id` — casse si l'un ou l'autre n'existe pas
- `TransferPosSaleToFolioAction` référence un folio inexistant
- Le CDC Vol.2 §14 exige explicitement cet agrégat

**Fichiers concernés** :
- Migration attendue : `hotel-erp-api/database/migrations/<date>_create_folios_table.php`
- Modèle attendu : `hotel-erp-api/app/Domain/Folio/Models/Folio.php` (+ `FolioCharge`, `FolioPayment`)
- Controller attendu : `hotel-erp-api/app/Http/Controllers/Api/V1/Folio/FolioController.php`
- Actions attendues : `OpenFolioAction`, `CloseFolioAction`, `PostChargeAction`, `PostPaymentAction`
- À corriger : `app/Domain/Billing/Actions/RecordPaymentAction.php:46-52` (autoriser standalone)
- À corriger : `app/Domain/Pos/Actions/TransferPosSaleToFolioAction.php:20-48`
- À corriger : `app/Domain/Room/Actions/AssignRoomToReservationAction.php:34-37` (muer Room.status, écrire ReservationLine.room_id)

**Fix proposé** : Cf. `docs/sprints/005-sprint-b1-folio-checkinout.md`.

**Sprint** : B1 (Folio + check-in/out).

---

## C2. 🔴 Pricing des réservations non persisté

**Description** : `CreateReservationAction` écrit `total_amount: 0` et `line_total: 0` (cf. `app/Domain/Reservation/Actions/CreateReservationAction.php:95-96, 112-114`). Le prix calculé par `QuoteReservationAction` est jeté. La réservation confirmée n'a pas de prix → impossible de facturer, générer un avoir, ou calculer le revenu.

**Impact** :
- Le client voit un prix dans le devis (quote) mais la réservation enregistrée n'a pas ce prix
- Aucun moyen de calculer le revenu attendu
- Aucun moyen de comparer le revenu par rate plan / segment
- Le `ExtendStayAction` n'ajoute pas le prix des nuits supplémentaires
- Le `ConfirmReservationAction` ne revalide pas le prix (rate drift non détecté)

**Fichiers concernés** :
- `app/Domain/Reservation/Actions/CreateReservationAction.php` — doit appeler `QuoteReservationAction` et persister le résultat
- `app/Domain/Reservation/Actions/ExtendStayAction.php` — doit recalculer via `CalculateRateAction`
- `app/Domain/Reservation/Actions/ConfirmReservationAction.php` — doit revalider le prix (drift protection)

**Fix proposé** : Cf. `docs/sprints/006-sprint-b2-pricing-persistence.md`.

**Sprint** : B2 (Pricing persistance).

---

## C3. 🔴 3 contract bugs bloquent le POS en production

### C3.1 `SettlePosSaleAction` casse pour les ventes direct/walk-in

**Description** : `SettlePosSaleAction` (canal DIRECT/WALK_IN) appelle `RecordPaymentAction` avec `folio_id: null, invoice_id: null`. Or `RecordPaymentAction` (`app/Domain/Billing/Actions/RecordPaymentAction.php:46-52`) exige exactement l'un des deux. → 422 systématique pour les ventes sans folio ouvert.

**Fichiers** :
- `app/Domain/Pos/Actions/SettlePosSaleAction.php:89-116`
- `app/Domain/Billing/Actions/RecordPaymentAction.php:46-52`

**Fix** : Créer `RecordCashPaymentAction` (spécialisé cash direct) OU autoriser `folio_id` et `invoice_id` optionnels dans `RecordPaymentAction` + flag `is_standalone`.

### C3.2 `SettleModal` envoie `"method": "OTHER"` non supporté

**Description** : Le composant `SettleModal` côté frontend restreint `method` à `"CASH" | "CARD" | "OTHER"` (`apps/app/src/features/pos/presentation/sale-detail-page.tsx:595, 602`). Backend `SettlePosSaleRequest` accepte `CASH,CARD,BANK_TRANSFER,CHECK,CITY_LEDGER,VOUCHER,ONLINE_GATEWAY`. → 422 si `OTHER` est envoyé.

**Fichiers** :
- `apps/app/src/features/pos/presentation/sale-detail-page.tsx:595`

**Fix** : Élargir l'enum frontend aux 7 méthodes du backend, supprimer `OTHER`.

### C3.3 `pos.sendLinesToKitchen` et `pos.markLineServed` 404

**Description** : Frontend `pos.sendLinesToKitchen(saleId)` appelle `POST /pos/sales/{saleId}/send` (`packages/api-client/src/modules/pos.ts:122-126`). Backend expose `POST /pos/sales/{id}/lines/{lineId}/send-to-kitchen` (route line-by-line, pas bulk). Le bouton "Tout envoyer" boucle sur des 404.

`pos.markLineServed(lineId)` appelle `POST /pos/sales/lines/{lineId}/serve` (frontend) — backend n'a pas cette route. Seul `bumpKitchenLine` (`/pos/kitchen/tickets/{lineId}/bump`) existe.

**Fichiers** :
- `packages/api-client/src/modules/pos.ts:122-131`
- `apps/app/src/features/pos/presentation/use-pos.ts:186-203`

**Fix** : Aligner le client pour appeler `/lines/{lineId}/send-to-kitchen` (single-line, dans une boucle frontend). Pour `markLineServed`, utiliser `bumpKitchenLine` ou créer la route.

**Sprint** : A3 (Contrat API ↔ Front).

---

## C4. 🔴 3 input drifts entre frontend et backend

### C4.1 `transferRoom` : `new_room_id` ↔ `to_room_id`

- Backend : `TransferRoomAction` lit `new_room_id` (input DTO ligne 27-29)
- Frontend : `ReservationsClient.transfer` envoie `to_room_id` (`packages/api-client/src/modules/reservations.ts:175`)

### C4.2 `extendStay` : `additional_nights` ↔ `new_check_out_date`

- Backend : `ReservationController::extend` (route `POST /reservations/{id}/extend` ligne 144-151) lit `additional_nights`
- Frontend : `ReservationsClient.extend` envoie `new_check_out_date` (`packages/api-client/src/modules/reservations.ts:160`)

### C4.3 `takeGuarantee` : `{guarantee_type, guarantee_reference}` ↔ `{amount, provider_reference}`

- Backend : `TakeGuaranteeAction` accepte `{guarantee_type, guarantee_reference}`
- Frontend : `ReservationsClient.takeGuarantee` envoie `{amount, provider_reference}` (`packages/api-client/src/modules/reservations.ts:129-137`)

**Impact** : chaque appel échoue silencieusement ou en 422.

**Sprint** : A3 (Contrat API ↔ Front).

---

## C5. 🔴 Page `(terminal)/reception` est un placeholder hardcodé

**Description** : `apps/app/app/(terminal)/reception/page.tsx:26` — `"Hôtel Maison · 120 chambres · 8 terminaux"` + 4 arrivées fictives + compteurs statiques. Aucune donnée réelle. La page la plus critique d'un hôtel (interface réception) n'est pas connectée à PowerSync ni à l'API.

**Impact** :
- Démos clients inutilisables
- Réception offline-first promise non tenue
- Le CDC Vol.2 §14 (check-in workflow) ne peut être démontré

**Fichiers concernés** :
- `apps/app/app/(terminal)/reception/page.tsx:1-151` — réécriture complète

**Fix proposé** : Cf. `docs/sprints/008-sprint-b4-reception-terminal.md`.

**Sprint** : B4 (Réception terminal réelle).

---

## C6. 🔴 Migration `lamport_counters` dupliquée — casse `migrate:fresh`

**Description** :
- `database/migrations/2026_07_14_180000_create_lamport_counters_table.php` — colonnes `id`, `establishment_id`, `scope`, **`current_seq`** (BIGINT), `timestamps`, unique `(establishment_id, scope)`, RLS.
- `database/migrations/2026_07_30_000005_create_lamport_counters_table.php` — colonnes `id`, `establishment_id`, `scope`, **`value`** (BIGINT), `timestamps`, RLS, FORCE RLS.

Le code canonique `LamportClock.php:65` lit `current_seq`. Mais les deux migrations créent la même table → la deuxième fait `CREATE TABLE` sur une table existante → erreur SQL.

**Impact** : `php artisan migrate:fresh --seed` casse systématiquement. Le dev local est cassé. Tout test E2E qui reset la DB casse.

**Fichiers concernés** :
- `hotel-erp-api/database/migrations/2026_07_14_180000_create_lamport_counters_table.php`
- `hotel-erp-api/database/migrations/2026_07_30_000005_create_lamport_counters_table.php`
- `hotel-erp-api/app/Support/Lamport/LamportClock.php:65` (référence canonique `current_seq`)

**Fix** : Supprimer `2026_07_30_000005` (migration redondante avec schéma incompatible).

**Sprint** : A1 (Stabilisation).

---

## C7. 🔴 `GenerateDailyHousekeepingPlanAction` lit une colonne inexistante

**Description** : `app/Domain/Housekeeping/Actions/GenerateDailyHousekeepingPlanAction.php:39-43` lit `Reservation::query()->whereDate('checked_out_at', $date)`. Or `checked_out_at` n'existe pas dans la migration `2026_07_15_210000_create_reservations_table.php` (qui n'a que `timestamps` + `softDeletes`). L'action retourne toujours un plan vide.

**Impact** :
- Le planning quotidien housekeeping (M15) est vide
- Les femmes de chambre n'ont aucune tâche assignée
- L'inspection qualité ne peut pas se déclencher

**Fichiers concernés** :
- `app/Domain/Housekeeping/Actions/GenerateDailyHousekeepingPlanAction.php:39-43`
- `database/migrations/2026_07_15_210000_create_reservations_table.php` (n'a pas `checked_out_at`)

**Fix** : 3 options (à arbitrer en session) :
- (a) Ajouter la colonne `checked_out_at` (nullable timestamp) à `reservations` + future écriture côté Check-out action (Module 14 — Sprint B1).
- (b) Réécrire la requête pour utiliser `reservation_lines.check_out_date` (déjà existant). Sémantique légèrement différente (date de départ planifiée vs réelle).
- (c) Utiliser une autre source (e.g. `room_status_history` ou `payments.occurred_at`).

**Sprint** : A1 (Stabilisation) — décision utilisateur requise.

---

## C8. 🟠 7 ADRs référencés mais inexistants

**Description** : ADR-0016, 0017, 0018, 0019, 0020, 0021, 0022 sont cités dans le code ou la matrice d'intégration mais aucun fichier `.md` n'existe dans `docs/decisions/`. Plus précisément :

| ADR | Référencé par | Titre inféré |
|---|---|---|
| **0016** | `apps/app/src/application/auth/session-provider.tsx` | Frontend authentication session flow (client + server) |
| **0017** | `packages/offline/` | PowerSync offline-first architecture |
| **0018** | `apps/app/package.json:21` | ESLint config deferred |
| **0019** | `packages/api-client/src/modules/maintenance.ts:121-128` | BackendEndpointNotImplementedError pattern |
| **0020** | `apps/app/src/presentation/layouts/platform/platform-shell.tsx:42-44` | PlatformShell multi-tenant bypass |
| **0021** | `docs/modules/integration-matrix.md:192` | Offline idempotence — UUID v7 + Lamport + idempotency_keys |
| **0022** | `docs/modules/integration-matrix.md:194` | Audit log append-only + correlation IDs (peut-être redondant avec ADR-0007) |

**Impact** :
- Documentation incohérente (références cassées)
- Les nouveaux agents ne peuvent pas comprendre les décisions architecturales

**Fix** : Écrire les 7 ADRs au format Michael Nygard (cf. `docs/AGENT-HANDOVER.md` §11).

**Sprint** : A1 (Stabilisation).

---

## C9. 🟠 Aucun en-tête de sécurité (CSP/HSTS/Helmet)

**Description** : Backend et frontend sans `Content-Security-Policy`, `X-Frame-Options`, `Strict-Transport-Security`, `X-Content-Type-Options`. Production exposure élevée.

**Impact** :
- Pas de protection contre XSS
- Pas de protection contre clickjacking
- Pas de protection contre MIME sniffing
- Pas de HSTS → downgrade attacks possibles
- Audit sécurité externe (Phase E1) lèvera ce point en P0

**Fichiers concernés** :
- `hotel-erp-api/bootstrap/app.php` (middleware)
- `hotel-erp-api/app/Http/Middleware/AddSecurityHeaders.php` (à créer)
- `hotel-erp-web/apps/app/next.config.mjs` (headers function)

**Fix** : Cf. `docs/sprints/002-sprint-a2-security.md`.

**Sprint** : A2 (Sécurité & conformité).

---

## C10. 🟠 Pas de tests E2E, pas d'architecture tests, pas de coverage gate

**Description** :
- Backend : `tests/Architecture/` directory vide. Architecture tests Pest non implémentés (AGENTS.md les annonce mais rien n'existe).
- Frontend : 2 fichiers Vitest seulement. Pas de coverage gate. Pas de Playwright.
- CI : backend root workflow a `--min=80` mais inner `hotel-erp-api/.github/workflows/api-ci.yml` ne l'a pas (contradiction).

**Impact** :
- Régressions non détectées
- Convention architecture (strict_types, no DB::, no as any) non enforced
- Aucun test E2E des workflows critiques (check-in, check-out, POS settle)
- Couverture non mesurée → dette invisible

**Fichiers concernés** :
- `hotel-erp-api/tests/Architecture/` (vide, à créer)
- `hotel-erp-api/phpunit.xml` (ajouter `<coverage>` block)
- `hotel-erp-web/apps/app/vitest.unit.config.ts` (coverage gate)
- `hotel-erp-web/apps/app/tests/setup.ts` (existe, vide)
- `hotel-erp-web/apps/app/e2e/` (n'existe pas)
- `.github/workflows/api-ci.yml` + `web-ci.yml`

**Fix** : Cf. `docs/sprints/004-sprint-a4-tests-foundation.md`.

**Sprint** : A4 (Base de tests).

---

## Récapitulatif

| ID | Sévérité | Sprint | Statut |
|---|---|---|---|
| C1 | 🔴 | B1 | ⬜ |
| C2 | 🔴 | B2 | ⬜ |
| C3 | 🔴 | A3 | ✅ Done |
| C4 | 🔴 | A3 | ✅ Done |
| C5 | 🔴 | B4 | ⬜ |
| C6 | 🔴 | A1 | ✅ Done |
| C7 | 🔴 | A1 | ✅ Done (option b — `reservation_lines.check_out_date`) |
| C8 | 🟠 | A1 | ✅ Done |
| C9 | 🟠 | A2 | ✅ Done |
| C10 | 🟠 | A4 | 🟧 Partiel (sécurité contribute) |

**Statut global** : 7 findings fermés (C3, C4, C6, C7, C8, C9, C10 partiel), 3 ouverts (C1, C2, C5).

**Prochain sprint** : A4 (Base de tests — architecture tests Pest + coverage gate + E2E Playwright).