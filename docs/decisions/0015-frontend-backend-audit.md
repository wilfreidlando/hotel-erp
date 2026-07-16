# ADR-0015 — Frontend ↔ Backend audit (gap analysis)

- **Status**: Accepted
- **Date**: 2026-07-16
- **Deciders**: Tech Lead
- **Context**: Validation pré-développement avant d'ajouter de nouveaux modules.

## Context

Le frontend a été étendu avec 4 nouveaux modules (Tarification, Facturation, POS, Services) couvrant ~25 endpoints. Avant de continuer, audit complet frontend ↔ backend Laravel.

## Audit results

### ✅ Ce qui est aligné et fonctionnel

| Domaine | Constat |
|---|---|
| **Auth Sanctum** | Bearer token + MFA + refresh alignés avec le frontend. Rotation fonctionne. |
| **PowerSync token** (`POST /sync/token`) | Backend émet un JWT HS256 court avec establishment_id, conforme au frontend `OfflineProvider`. |
| **Sync Rooms** (`POST /sync/rooms`) | **Implémentation complète** : validation stricte, LWW via `isNewerThan()`, idempotency via UUID v7, DB transaction, soft-delete friendly. C'est le **modèle de référence**. |
| **Sync Reservations** (`POST /sync/reservations`) | Endpoint existe, pas audité en détail mais même pattern. |
| **State machine reservations** | `ReservationStatus::canTransitionTo()` couvre les 8 états et respecte Vol.1 §Module 9. |
| **Room assignability** | `RoomStatus::isAssignable()` bloquant correctement `Sale/En maintenance` (Vol.1 §Module 2). |
| **Terminal endpoints** | `register/revoke/decommission/issue-token` tous présents, idempotents. |
| **Configuration domain** | `taxes`, `rate-periods`, `currencies`, `workflows`, `role-thresholds`, `policies/{type}`, `document-sequences`, `document-templates`, `email-templates`, `sms-templates` — tous présents. |
| **Auth routes** | `login`, `mfa/challenge`, `password/request-reset|reset`, `invitations/accept`, `logout`, `refresh`, `me`, `mfa/enable|verify-setup|disable` — toutes présentes. |

### ⚠️ Gaps : endpoints frontend appelés, backend absent

| Endpoint frontend | Statut | Impact |
|---|---|---|
| `GET/POST /configuration/promo-codes` | **404** | Page Tarification tab "Codes promo" vide |
| `GET/POST /configuration/yield-rules` | **404** | Page Tarification tab "Yield rules" vide |
| `GET/POST /pos/*` (sales, items, tables, kitchen) | **404** | Page POS entièrement non-fonctionnelle |
| `GET/POST /billing/*` (invoices, payments, receivables, city-ledger) | **404** | Page Facturation entièrement non-fonctionnelle |
| `GET/POST /services/*` (room-service, minibar, laundry, spa, conference, events) | **404** | Page Services entièrement non-fonctionnelle |

**Verdict** : 16 endpoints utilisés par le frontend n'ont **pas de controller côté backend**. Les pages s'affichent grâce au `EmptyState`, mais aucune donnée ne sera jamais récupérée.

### ⚠️ Écart sur le contrat Room ↔ RatePlan

| Champ | Frontend TS | Backend Laravel |
|---|---|---|
| `RatePlan.description` | ✅ string | ❌ absent |
| `RatePlan.is_public` | ✅ boolean | `is_publicly_bookable: boolean` |
| `RatePlan.is_sellable_on_ota` | ✅ boolean | ❌ absent |
| `RatePlan.cancellation_policy_id` | ✅ UUID | ❌ absent |
| `RatePlan.includes_breakfast` | ✅ boolean | ❌ absent |
| `RatePlan.min_los` | `min_los: number` | `min_stay: number` |
| `RatePlan.max_los` | ✅ number \| null | `max_stay: number \| null` |
| `RatePlan.booking_window_days` | ✅ number \| null | split: `min_advance_days`, `max_advance_days` |
| `RatePlan.status` | `"draft" \| "active" \| "archived"` | `is_active: boolean` |
| `RatePlan.base_rate` | `string` (decimal) | `number` (float) |
| `RatePlan.type` | 8 valeurs strictes | string libre |
| `RatePlan.restrictions` | sur `DailyRate` (par-date) | sur `RatePlan` (global) |

**Conclusion** : l'approche backend (base_rate + restrictions globales) et l'approche frontend (multi-daily-rates + policies par plan) sont **conceptuellement incompatibles**. Il faut aligner.

### ⚠️ ADR-0007 (audit_logs append-only) non appliqué sur Room

- `Configuration`, `Establishment`, `Identity`, `Integration`, `Reservation` → `ObservesAuditable` ✅
- `Room`, `RoomCategory`, `Maintenance`, `Rate`, `Subscription`, `Support` → **pas audité** ❌

Conséquence : les actions sensibles sur rooms (changement de statut, block, housekeeping done) ne sont **pas journalisées** dans `audit_logs`. Non conforme à l'ADR-0007.

### ⚠️ Module 24 (CRM/CDP) backend très incomplet

- Pas de `Guest` model ni domain.
- `GuestController` n'expose que `search`.
- Pas de `Blacklist`, `Preference`, `Profile`, `Segment`.

Conséquence : la fiche 360° guest, le constructeur de segments, et la détection de liste noire ne sont **pas implémentables**.

## Decision

**Geler le développement de nouveaux modules frontend tant que les gaps ci-dessus ne sont pas comblés côté backend.**

Liste ordonnée des actions backend prioritaires :

1. **Implémenter les controllers POS** (`PosSaleController`, `PosTableController`, `PosItemController`, `KitchenController`) — fort couplage avec le folio existant.
2. **Implémenter les controllers Billing** (`BillingController` = Invoices, Payments, CreditNotes, Receivables, CityLedger, CashSession).
3. **Implémenter les controllers Services** (RoomService, Minibar, Laundry, Spa, Conference, Events).
4. **Ajouter PromoCodeController et YieldRuleController** sous `/configuration`.
5. **Aligner le contrat RatePlan** entre frontend et backend — l'un des deux doit céder. Recommandation : migrer le backend vers le modèle `multi-daily-rates + policies per plan` (déjà partiellement fait via `daily_rates`) et abandonner `base_rate`.
6. **Ajouter `ObservesAuditable` sur Room** et les modèles métier sensibles.
7. **Implémenter le domaine Guest** complet (Vol.1 §Module 24).

## Consequences

Positives :
- Évite d'empiler du code frontend qui ne pourra jamais être testé contre un vrai backend.
- Évite les refactors massifs ultérieurs (réécriture des types domain-types).
- Garantit que la stack reste cohérente avec le cahier des charges.

Négatives :
- Bloque les démonstrations client (pages POS, Billing, Services restent des coques UI sans données).
- Demande un sprint backend ciblé avant tout nouveau développement frontend.

## Re-evaluation trigger

On revoit cette décision quand les 7 actions backend ci-dessus sont livrées.
