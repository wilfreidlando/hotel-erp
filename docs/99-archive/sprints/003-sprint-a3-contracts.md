# Sprint A3 — Contrat API ↔ Frontend

> **Phase** : A (Fondations)
> **Effort** : 5 jours-homme
> **Dépendances** : A1 ✅
> **Status** : ⬜ Pending
> **Findings fermés** : C3 (3 contract bugs POS), C4 (3 input drifts)

## Objectif

Aligner tous les contrats API ↔ Frontend. Éliminer les 3 contract bugs POS bloquants (HOTFIX-CHECKLIST#c3) et les 3 input drifts entre frontend et backend (HOTFIX-CHECKLIST#c4).

À l'issue : toutes les méthodes du `@hotel-erp/api-client` ont un typage strict aligné avec le backend Laravel ; les démos POS fonctionnent ; les workflows M9 (Réservations) sont fonctionnels.

## Tâches

### A3.1 — Aligner les 3 input drifts Réservations (1.5 h)

**Drift 1 : `transferRoom`** — `new_room_id` ↔ `to_room_id`

**Décision** : standardiser sur `to_room_id` (sémantique plus claire, déjà utilisée côté frontend).
- Backend `app/Domain/Reservation/Actions/Inputs/TransferRoomInput.php` : renommer le champ.
- Frontend `packages/api-client/src/modules/reservations.ts:175` : déjà OK.

**Drift 2 : `extendStay`** — `additional_nights` ↔ `new_check_out_date`

**Décision** : standardiser sur `additional_nights` (logique backend plus simple, calcule check_out_date via nightly_rate).
- Frontend `packages/api-client/src/modules/reservations.ts:160` : utiliser `additional_nights` + `reason?`.

**Drift 3 : `takeGuarantee`** — `{guarantee_type, guarantee_reference}` ↔ `{amount, provider_reference}`

**Décision** : standardiser sur `{amount, provider_reference, kind}` (kind = DEPOSIT/CARD_GUARANTEE/etc.).
- Backend `app/Domain/Reservation/Actions/Inputs/TakeGuaranteeInput.php` : aligner.
- Frontend `packages/api-client/src/modules/reservations.ts:129-137` : aligner.

### A3.2 — Fixer les 3 contract bugs POS (2 h)

**Bug 1 : `SettlePosSaleAction` direct-channel casse**

Fichier : `hotel-erp-api/app/Domain/Billing/Actions/RecordPaymentAction.php:46-52`

**Décision** : autoriser `folio_id` et `invoice_id` tous deux null si `kind === STANDALONE_CASH`. Créer un enum `PaymentKind` (déjà existant probablement) avec ce cas.

```php
// Dans RecordPaymentAction
if ($input->folio_id === null && $input->invoice_id === null) {
    if ($input->kind !== PaymentKind::STANDALONE_CASH) {
        throw new \DomainException('folio_id or invoice_id is required unless kind is STANDALONE_CASH.');
    }
}
```

Ajouter `STANDALONE_CASH` à l'enum `PaymentKind` (sprint C1 ou ici).

**Bug 2 : `SettleModal` envoie `"method": "OTHER"`**

Fichier : `apps/app/src/features/pos/presentation/sale-detail-page.tsx:595`

Remplacer l'enum frontend `["CASH", "CARD", "OTHER"]` par :
```typescript
type PaymentMethod = "CASH" | "CARD" | "BANK_TRANSFER" | "CHECK" | "CITY_LEDGER" | "VOUCHER" | "ONLINE_GATEWAY";
```

Ajouter un Select avec ces 7 options + icônes distinctes.

**Bug 3 : `pos.sendLinesToKitchen` 404**

Fichier : `packages/api-client/src/modules/pos.ts:122-126`

Aligner sur la route backend `/pos/sales/{saleId}/lines/{lineId}/send-to-kitchen` :

```typescript
// Renommer en sendLineToKitchen (singular)
async sendLineToKitchen(saleId: UUID, lineId: UUID): Promise<PosSale> {
  return this.http.fetchJson<PosSale>(`/pos/sales/${saleId}/lines/${lineId}/send-to-kitchen`, { method: 'POST' });
}
```

Pour `markLineServed`, créer la route backend `POST /pos/sales/lines/{lineId}/serve` (équivalent à `bumpKitchenLine` mais côté `sale` au lieu de `kitchen/tickets`) OU aligner le client sur `bumpKitchenLine`.

### A3.3 — Audit complet API ↔ Frontend (1.5 h)

Pour chaque méthode de `@hotel-erp/api-client` :
1. Comparer la signature attendue par le frontend avec la signature effectivement acceptée par le backend.
2. Si drift : créer une entrée dans ce tableau de drift, prioriser, et fixer.

| Méthode | Drift | Statut |
|---|---|---|
| `ReservationsClient.transfer` | `new_room_id` → `to_room_id` | À fixer A3.1 |
| `ReservationsClient.extend` | `new_check_out_date` → `additional_nights` | À fixer A3.1 |
| `ReservationsClient.takeGuarantee` | `{amount, provider_reference}` → aligner sur backend | À fixer A3.1 |
| `PosClient.sendLinesToKitchen` | Route inexistante | À fixer A3.2 |
| `PosClient.markLineServed` | Route inexistante | À fixer A3.2 |
| `Guest` domain-types vs `GuestResource` | Champs différents | À fixer en C5 (sprint C5) |
| `RatePlansClient.calculate` | OK | ✅ |
| ... | ... | ... |

### A3.4 — Tests d'intégration frontend (E2E API contract) (1 h)

Installer un test E2E simple qui :
1. Login en tant qu'admin
2. Crée une réservation via `POST /reservations`
3. Vérifie que la réservation apparaît dans `GET /reservations`

Fichier à créer : `hotel-erp-api/tests/Feature/Api/V1/Reservation/ReservationContractTest.php`

But : si une future modification du contrat casse un client TS, ce test casse aussi (et inversement).

## Quality gates

```bash
cd hotel-erp-api
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
php artisan test --parallel

# Test manuel POS settle avec channel DIRECT
docker exec hotel-erp-api php scripts/smoke-test-pos-settle.php  # à créer si pas existant
```

## Commits

```
fix(api): align ReservationsClient transfer/extend/takeGuarantee with backend

Refs: docs/sprints/003-sprint-a3-contracts.md
Refs: HOTFIX-CHECKLIST.md#c4
```

```
fix(api): align PosClient with backend routes (sendLinesToKitchen, markLineServed, settle method)

Refs: docs/sprints/003-sprint-a3-contracts.md
Refs: HOTFIX-CHECKLIST.md#c3
```

```
fix(billing): allow standalone cash payment in RecordPaymentAction

Refs: docs/sprints/003-sprint-a3-contracts.md
Refs: HOTFIX-CHECKLIST.md#c3.1
```

```
feat(test): add API contract test for reservation create+list

Refs: docs/sprints/003-sprint-a3-contracts.md
```

## Critère d'acceptation

- ✅ Les 3 input drifts Réservations corrigés (transfer/extend/takeGuarantee)
- ✅ Les 3 contract bugs POS corrigés (sendLinesToKitchen/markLineServed/settle method)
- ✅ `RecordPaymentAction` accepte standalone cash
- ✅ Test E2E API contract pour réservation passe
- ✅ 0 régression sur tests existants
- ✅ HOTFIX-CHECKLIST#c3 et #c4 marqués ✅