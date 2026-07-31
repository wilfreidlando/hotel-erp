# Sprint B1 — Folio + check-in/out

> **Phase** : B (E2E workflows 🟡 → ✅)
> **Effort** : 5 jours-homme
> **Dépendances** : Phase A ✅ (A1, A2, A3, A4)
> **Status** : ⬜ Pending
> **Findings fermés** : C1 (HOTFIX-CHECKLIST), C7 (si option (a) retenue)

## Objectif

Implémenter le **module Folio manquant** + les endpoints **check-in** et **check-out** + corriger l'**assignation de chambre** (HOTFIX-CHECKLIST#c1).

À l'issue : le workflow check-in → séjour → check-out → facturation fonctionne end-to-end.

## Contexte métier

Le **Folio** est l'agrégat central du séjour d'un client dans un hôtel : il consolide TOUTES les charges (chambre, room service, minibar, spa, etc.) et TOUS les paiements. Quand un client arrive (check-in), on lui ouvre un folio. Quand il part (check-out), on ferme le folio, on génère la facture finale, on encaisse.

Actuellement, le projet a des colonnes `folio_id` partout mais aucun modèle `Folio`. C'est le **module manquant le plus critique** pour la production.

## Tâches

### B1.1 — Migration `folios` (0.5 h)

**Fichier** : `hotel-erp-api/database/migrations/2026_07_30_000010_create_folios_table.php`

Tables à créer :
- `folios` : `id` (UUID v7), `establishment_id`, `reservation_id`, `guest_id`, `status` (OPEN/CLOSED/CANCELLED), `opened_at`, `closed_at`, `balance_cents` (BIGINT, pas de floats !), `currency`, `opened_by_user_id`, `closed_by_user_id`, timestamps, soft delete.
- `folio_charges` : `id`, `folio_id`, `pos_sale_line_id?`, `reservation_line_id?`, `spa_booking_id?`, `minibar_consumption_id?`, `service_order_id?`, `description`, `quantity`, `unit_price_cents`, `total_cents`, `tax_id`, `occurred_at`, `posted_by_user_id`, timestamps, soft delete.
- `folio_payments` : `id`, `folio_id`, `payment_id` (FK vers `payments`), `amount_cents`, `currency`, `posted_at`, timestamps.

Toutes avec :
- RLS activée + FORCE.
- Index `(establishment_id, status)` + `(folio_id)`.
- `lamport_seq` (offline-first ready).

### B1.2 — Modèles Folio (1 h)

**Fichiers à créer** :
- `hotel-erp-api/app/Domain/Folio/Models/Folio.php`
- `hotel-erp-api/app/Domain/Folio/Models/FolioCharge.php`
- `hotel-erp-api/app/Domain/Folio/Models/FolioPayment.php`
- `hotel-erp-api/app/Domain/Folio/Models/FolioStatus.php` (enum : OPEN, CLOSED, CANCELLED)

Tous étendent `Model`, utilisent `BelongsToTenant`, `ObservesAuditable`, `SoftDeletes` (sauf `FolioStatus` qui est enum).

### B1.3 — Actions Folio (1.5 h)

**Fichiers à créer** :
- `app/Domain/Folio/Actions/OpenFolioAction.php`
- `app/Domain/Folio/Actions/CloseFolioAction.php`
- `app/Domain/Folio/Actions/PostChargeAction.php`
- `app/Domain/Folio/Actions/PostPaymentAction.php`
- `app/Domain/Folio/Actions/Inputs/OpenFolioInput.php`
- `app/Domain/Folio/Actions/Inputs/PostChargeInput.php`
- `app/Domain/Folio/Actions/Inputs/PostPaymentInput.php`

**Logique clé** :
- `OpenFolioAction` : crée un folio OPEN, retourne son ID. Idempotent (input `idempotency_key`).
- `PostChargeAction` : insère une `folio_charges`, met à jour `folios.balance_cents`.
- `PostPaymentAction` : insère une `folio_payments`, met à jour `folios.balance_cents`.
- `CloseFolioAction` : vérifie que `balance_cents === 0`, sinon lève `FolioNotBalancedException`. Transitionne le folio à CLOSED.

**Events émis** : `FolioOpened`, `FolioChargePosted`, `FolioPaymentPosted`, `FolioClosed`.

### B1.4 — Endpoints check-in / check-out (1 h)

**Fichier** : `app/Http/Controllers/Api/V1/Reservation/CheckInOutController.php` (nouveau)

Endpoints :
- `POST /reservations/{id}/check-in` — body `{ room_id, expected_check_out_time, idempotency_key }`. Appelle :
  - `OpenFolioAction` (nouveau folio lié à la réservation)
  - `AssignRoomToReservationAction` (corrigée : mute Room.status, écrit ReservationLine.room_id)
  - `ConfirmReservationAction` (transition à CHECKED_IN)
  - Émet `GuestCheckedIn` event (cf. AGENTS.md)
- `POST /reservations/{id}/check-out` — body `{ actual_check_out_time, idempotency_key }`. Appelle :
  - `CloseFolioAction` (vérifie balance = 0)
  - `MarkRoomStatusAction` (Room → VACANT_DIRTY)
  - Transition à CHECKED_OUT
  - Émet `GuestCheckedOut` event

**Fichier** : `routes/api.php` — enregistrer les 2 routes.

### B1.5 — Corriger `AssignRoomToReservationAction` (0.5 h)

**Fichier** : `hotel-erp-api/app/Domain/Room/Actions/AssignRoomToReservationAction.php:30-55`

Ajouter :
```php
// Transition Room → OCCUPIED_CLEAN (si room VACANT_CLEAN) ou OCCUPIED_DIRTY
$room->changeStatus(RoomStatus::OCCUPIED_CLEAN, reason: 'Assigned to reservation ' . $reservation->id);

// Écrire ReservationLine.room_id
$line->room_id = $room->id;
$line->save();
```

### B1.6 — Frontend : hooks + page check-in (1 h)

**Fichiers à créer** :
- `apps/app/src/features/check-in/presentation/use-check-in.ts`
- `apps/app/src/features/check-in/presentation/check-in-sheet.tsx`
- `apps/app/src/features/check-in/presentation/check-out-sheet.tsx`
- Mettre à jour `apps/app/src/features/reservations/presentation/reservation-list-page.tsx` pour ouvrir le check-in sheet au clic sur une réservation CONFIRMED.

**API client** : ajouter `checkIn(reservationId, input)` + `checkOut(reservationId, input)` dans `packages/api-client/src/modules/reservations.ts`.

## Quality gates

```bash
cd hotel-erp-api
docker compose -f ../docker-compose.api.yml up -d
docker exec hotel-erp-api php artisan migrate:fresh --seed
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
php artisan test --parallel --coverage --min=80

# Smoke-test check-in/out
docker exec hotel-erp-api php scripts/smoke-test-check-in-out.php  # à créer
```

## Commits

```
feat(folio): create folio + folio_charges + folio_payments tables

Refs: docs/sprints/005-sprint-b1-folio-checkinout.md
Refs: HOTFIX-CHECKLIST.md#c1
```

```
feat(folio): implement OpenFolio, PostCharge, PostPayment, CloseFolio actions

Refs: docs/sprints/005-sprint-b1-folio-checkinout.md
```

```
feat(reservation): add check-in and check-out endpoints

Refs: docs/sprints/005-sprint-b1-folio-checkinout.md
```

```
fix(room): AssignRoomToReservation now mutes Room.status and writes ReservationLine.room_id

Refs: docs/sprints/005-sprint-b1-folio-checkinout.md
Refs: HOTFIX-CHECKLIST.md#c1
```

```
feat(frontend): check-in and check-out sheets on reservation list

Refs: docs/sprints/005-sprint-b1-folio-checkinout.md
```

## Critère d'acceptation

- ✅ Migrations `folios`, `folio_charges`, `folio_payments` créées, RLS OK
- ✅ `OpenFolioAction` idempotent, génère Lamport seq
- ✅ Check-in : ouvre folio + assigne room + transition status
- ✅ Check-out : ferme folio + balance 0 requis + invoice auto-générée (sprint B3)
- ✅ Hooks frontend `useCheckIn` + `useCheckOut` fonctionnels
- ✅ Test Pest pour le workflow check-in → check-out
- ✅ 0 régression
- ✅ HOTFIX-CHECKLIST#c1 marqué ✅