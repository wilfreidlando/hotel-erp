# Sprint F5 (Frontend) — Zod + State machines miroirs + Tests cross-tenant

> **Statut** : Planifié  
> **Date** : 02/08/2026  
> **Durée estimée** : 5-6 jours-homme  
> **Branche** : `feat/frontend/zod-statemachine-tests`  
> **Trigger** : Audit (01/08/2026) — Zod utilisé uniquement dans `account-page.tsx`, state machines miroirs absentes pour Reservation/Folio/CheckIn, aucun test E2E cross-tenant.

---

## Objectif

Renforcer la robustesse du frontend avec validation client (Zod), state machines miroirs pour toutes les bounded contexts, et tests E2E d'isolation multi-tenant.

**Critères d'acceptation** :

- Zod schemas sur les 20 features les plus utilisées
- State machines miroirs complètes : `Reservation`, `Folio`, `CheckIn`, `Maintenance` (déjà OK), `Room`
- Tests Playwright cross-tenant (2 établissements, 2 users, vérifier isolation)
- Tests Playwright offline (réseau désactivé → check-in → réseau rétabli → sync)

---

## Tickets

### F5-T1 — Zod schemas (20 features)
**Fichiers** (nouveaux) :
- `apps/app/src/features/<feature>/schemas/<entity>.schema.ts` × 20

Liste :
- check-in.schema.ts (checkIn, checkOut)
- reservation.schema.ts (create, update, cancel, guarantee, noShow)
- room.schema.ts (block, setStatus)
- folio.schema.ts (postCharge, recordPayment, closeFolio)
- payment.schema.ts (record)
- invoice.schema.ts (create, issue, cancel)
- tax.schema.ts (create, update, delete)
- currency.schema.ts (create, update)
- document-sequence.schema.ts (create, update)
- policy.schema.ts (12 types × create/update/delete)
- rate-period.schema.ts (create, update)
- document-template.schema.ts (create, update)
- email-template.schema.ts (create, update)
- sms-template.schema.ts (create, update)
- role-threshold.schema.ts (create, update)
- payment-method.schema.ts (create, update)
- workflow.schema.ts (create, update)
- maintenance.schema.ts (create, update, close)
- housekeeping.schema.ts (create, update, complete)
- audit.schema.ts (filters)

### F5-T2 — State machines miroirs
**Fichiers** (nouveaux ou complétés) :
- `apps/app/src/features/reservations/domain/reservation.ts` : `availableReservationActions(status)` (fait dans Sprint F2 mais dupliqué pour helper partagé)
- `apps/app/src/features/folio/domain/folio.ts` : `availableFolioActions(status)` (OPEN → close, postCharge, recordPayment)
- `apps/app/src/features/check-in/domain/check-in.ts` : `availableCheckInActions(status)`
- `apps/app/src/features/room/domain/room.ts` : `availableRoomActions(status)`

Chaque helper exporté comme fonction pure, testé unitairement.

### F5-T3 — Tests Playwright cross-tenant
**Fichier** : `apps/app/e2e/cross-tenant-isolation.spec.ts` (nouveau)

Scénario :
1. Créer 2 établissements `A` et `B` avec 2 users `userA`, `userB`
2. UserA crée une réservation dans A
3. UserB tente d'accéder à cette réservation (`GET /reservations/{id}`) → doit retourner 404
4. UserB tente d'accéder au folio → 404
5. UserB tente de modifier la réservation → 403

### F5-T4 — Tests Playwright offline (couche HTTP)
**Fichier** : `apps/app/e2e/offline-http.spec.ts` (nouveau)

Scénario :
1. Login
2. Naviguer vers `/reception`
3. Désactiver le réseau (`page.context().setOffline(true)`)
4. Vérifier que les listes cachées sont visibles
5. Tenter un check-in → doit afficher un message "Vous êtes hors ligne, l'opération sera synchronisée"
6. Réactiver le réseau → vérifier que la mutation est envoyée

### F5-T5 — Refactoring : utiliser les helpers state machine partout
**Fichiers** :
- `apps/app/src/features/reservations/presentation/reservation-list-page.tsx:175-208` (boutons d'action)
- `apps/app/src/features/folio/presentation/` (futur Sprint F3)
- `apps/app/src/features/room/presentation/` (boutons block/unblock)

Remplacer toutes les conditions hardcodées (`status === "OPEN"`, etc.) par appels aux helpers `availableActions(status)`.

---

## Effort

| Ticket | Estimation |
|---|---|
| F5-T1 — Zod (20 schemas) | 2j |
| F5-T2 — State machines | 1j |
| F5-T3 — Tests cross-tenant | 1j |
| F5-T4 — Tests offline HTTP | 1j |
| F5-T5 — Refactor consumers | 1j |
| **Total** | **~6j** |

---

## Dépendances

- **Bloque** : aucune (amélioration continue)
- **Dépend de** : Sprint F2/F3 (state machines miroirs créées avec les features)

---

## Risques

- 20 schemas Zod = beaucoup de boilerplate (factory function recommandée)
- Tests cross-tenant fragiles en CI (timing, seed data)
- Helpers state machine doivent rester synchronisés avec le backend (considérer générer depuis `domain-types`)