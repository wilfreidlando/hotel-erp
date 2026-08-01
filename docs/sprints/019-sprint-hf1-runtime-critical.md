# Sprint HF1 — Runtime Critical Fixes

> **Statut** : Planifié  
> **Date** : 01/08/2026  
> **Durée estimée** : 2.5 jours (~18h)  
> **Branche** : `hotfix/sprint-hf1-runtime-critical`  
> **Trigger** : Audit statique des modules Stock / POS / Billing / Folio (01/08/2026) ayant révélé ~60 anomalies dont ~20 bloquantes.

---

## Objectif

Débloquer l'exécution runtime des 4 modules cœur (Inventory, POS, Billing, Folio) en supprimant les crashes instantanés, en restaurant l'instanciation des events, en alignant les DTOs avec les FormRequests, et en ajoutant les colonnes DB manquantes.

**Critères d'acceptation globaux** :

- `composer dump-autoload` passe sans erreur fatale
- `php artisan route:list` liste tous les endpoints sans warning
- Tests Pest existants passent : `FolioContractTest`, `PosContractTest`, `ReservationContractTest`, `CheckInOutContractTest`, `ArchitectureTest`
- Aucune `ArgumentCountError`, `BadMethodCallException`, ou `Undefined index` sur les endpoints documentés
- Aucune `column "deleted_at" does not exist` sur les modèles avec `SoftDeletes`

---

## Contexte

Suite à l'audit statique exhaustif des modules Inventory, POS, Billing, Folio, environ 60 anomalies ont été identifiées, dont 20 bloquantes empêchant toute utilisation réelle des endpoints. Les modules sont architecturalement structurés (BelongsToTenant + RLS, Lamport, idempotency, audit, FormRequest→Action→Resource) mais leur implémentation métier est inachevée ou cassée.

Les bugs les plus graves :

1. **Events Inventory impossibles à instancier** : `parent::__construct()` sans `establishmentId` → `ArgumentCountError` à chaque émission → `RecordStockMovementAction` rollback systématiquement
2. **Events POS déclarés avec `implements DomainEvent`** (classe abstraite) → erreur de compilation PHP
3. **DTOs POS incompatibles avec les controllers** (clefs attendues ≠ clefs envoyées)
4. **`Request::validated()` sur `Request` standard** → `BadMethodCallException` sur 6 endpoints
5. **Colonnes `deleted_at` manquantes** sur 7 tables alors que les modèles utilisent `SoftDeletes`
6. **Lignes enfants Inventory sans `establishment_id`** malgré contraintes NOT NULL + RLS
7. **`stock_operation_id`** (UUID en DB) reçoit des strings non-UUID
8. **Template PDF facture** utilise des champs inexistants du modèle Invoice
9. **Listener `NotifyOnCheckInCompleted`** enregistré sur event `GuestCheckedIn` qui n'existe pas
10. **Exceptions domain non mappées** dans `bootstrap/app.php` → 500 au lieu de 409/422

---

## Tickets

### T1 — Corriger les 5 events POS : `implements` → `extends DomainEvent`

**Fichiers** :
- `app/Domain/Pos/Events/PosSaleOpened.php`
- `app/Domain/Pos/Events/PosSaleLineAdded.php`
- `app/Domain/Pos/Events/PosSaleSettled.php`
- `app/Domain/Pos/Events/PosSaleTransferredToFolio.php`
- `app/Domain/Pos/Events/PosSaleCancelled.php`

**Bug actuel** :
```php
final readonly class PosSaleSettled implements DomainEvent { ... }
// ❌ DomainEvent est une classe abstraite, pas une interface
```

**Correctif** :
```php
final class PosSaleXxx extends DomainEvent {
    public function __construct(
        public readonly PosSale $sale,
        public readonly string $actorId,
    ) {
        parent::__construct(
            establishmentId: app(\App\Support\Tenancy\Contracts\TenancyContext::class)
                ->currentEstablishmentId() ?? ''
        );
    }
}
```

**Acceptance** : `php -l` passe sur les 5 fichiers ; `app(PosSaleSettled::class)` ne lève plus d'erreur d'instanciation.

---

### T2 — Corriger les 4 events Inventory : passer `establishmentId` à `parent::__construct()`

**Fichiers** :
- `app/Domain/Inventory/Events/StockLevelLow.php`
- `app/Domain/Inventory/Events/StockOutOfStock.php`
- `app/Domain/Inventory/Events/StockTransferCompleted.php`
- `app/Domain/Inventory/Events/InventoryCountValidated.php`
- `app/Domain/Inventory/Events/InventoryCountStarted.php`
- `app/Domain/Inventory/Events/StockMovementRecorded.php`

**Bug actuel** :
```php
public function __construct(public readonly StockItem $item, ...) {
    parent::__construct();
    // ❌ ArgumentCountError: DomainEvent attend establishmentId
}
```

**Correctif** : remplacer `parent::__construct()` par `parent::__construct(establishmentId: app(TenancyContext::class)->currentEstablishmentId() ?? '')`.

**Acceptance** : `RecordStockMovementAction::execute()` n'échoue plus sur ArgumentCountError ; le stock est correctement mis à jour.

---

### T3 — Créer les 3 events Billing manquants

**Fichiers à créer** :
- `app/Domain/Billing/Events/InvoiceCreated.php`
- `app/Domain/Billing/Events/InvoiceIssued.php`
- `app/Domain/Billing/Events/PaymentRefunded.php`

**Pattern** :
```php
final class InvoiceIssued extends DomainEvent
{
    public function __construct(
        public readonly string $invoiceId,
        public readonly string $establishmentId,
        public readonly string $actorId,
        public readonly int $totalCents,
    ) {
        parent::__construct(establishmentId: $establishmentId);
    }
}
```

**Acceptance** : `CreateInvoiceAction` et `BillingController::issueInvoice` peuvent instancier leurs events sans `Class not found`.

---

### T4 — Aligner les 4 DTOs POS sur les FormRequests

**Fichiers** :
- `app/Domain/Pos/Actions/Inputs/SettlePosSaleInput.php` (l.24-43) — attend `sale` (objet), reçoit `sale_id`
- `app/Domain/Pos/Actions/Inputs/AddPosLineInput.php` (l.28-39) — attend `item` (objet), reçoit `item_id`
- `app/Domain/Pos/Actions/Inputs/ApplyPosAdjustmentInput.php` (l.31-44) — attend `sale` + `authorizing_user_id` non nullable
- `app/Domain/Pos/Actions/Inputs/CreatePaymentInput.php` (l.45-64) — attend `establishment` (objet), reçoit `establishment_id`

**Correctif par fichier** : adapter `fromArray()` pour consommer les clefs réellement envoyées par les FormRequests.

**Acceptance** : tests `PosContractTest` passent sans modification.

---

### T5 — Remplacer `Illuminate\Http\Request` par FormRequest sur 6 endpoints

**Fichiers** :
- `app/Http/Controllers/Api/V1/Pos/PosController.php` : `createTable`, `updateTable`, `createItem`, `updateItem`
- `app/Http/Controllers/Api/V1/Billing/BillingController.php` : `createCityLedger`, `updateCityLedger`

**FormRequests à créer** :
- `CreatePosTableRequest`, `UpdatePosTableRequest`
- `CreatePosItemRequest`, `UpdatePosItemRequest`
- `CreateCityLedgerRequest`, `UpdateCityLedgerRequest`

**Correctif** : injecter les FormRequests au lieu du Request standard dans les méthodes concernées.

**Acceptance** : aucun `BadMethodCallException` sur `$request->validated()`.

---

### T6 — Ajouter les colonnes `deleted_at` manquantes (7 tables)

**Nouvelle migration** : `2026_08_01_000001_add_missing_deleted_at_columns.php`

**Tables** :
- `stock_movements` (modèle `StockMovement.php:46`)
- `invoice_lines` (modèle `InvoiceLine.php:33`)
- `invoice_taxes` (modèle `InvoiceTax.php:21`)
- `payments` (modèle `Payment.php:42`)
- `credit_note_lines` (modèle `CreditNoteLine.php:17`)
- `cash_sessions` (modèle `CashSession.php:23`)
- `receivables` (modèle `Receivable.php:21`)

```php
Schema::table('stock_movements', fn(Blueprint $t) => $t->softDeletes());
// ... idem pour les 6 autres tables
```

**Acceptance** : `StockMovement::all()` ne lève plus `column "deleted_at" does not exist`.

---

### T7 — Ajouter `establishment_id` aux lignes enfants Inventory

**Nouvelle migration** : `2026_08_01_000002_add_establishment_id_to_inventory_lines.php`

**Tables** :
- `stock_inventory_count_lines`
- `stock_transfer_lines`
- `stock_lot_movements`

Pour chaque table : ajouter `establishment_id UUID NOT NULL` + FK + index + RLS policy.

**Modèles à mettre à jour** :
- `StockTransferLine`, `StockInventoryCountLine` : ajouter `establishment_id` à `$fillable` + trait `BelongsToTenant`
- Actions : propager `establishment_id` du parent vers les lignes

**Acceptance** : insertion de ligne ne viole plus NOT NULL ni RLS.

---

### T8 — Aligner le template PDF facture avec le modèle Invoice

**Fichiers** :
- `resources/views/pdf/invoice.blade.php` : remplacer `due_date` → `due_at`, `unit_price_ht` → `unit_price`, `total_ht` → `amount`
- `app/Domain/Billing/Actions/GenerateInvoicePdfAction.php` : `$invoice->load(['lines', 'taxes', 'establishment'])` avant le render

**Acceptance** : `GET /billing/invoices/{id}/pdf` retourne un PDF sans erreurs Blade.

---

### T9 — Générer des UUIDs valides pour `stock_operation_id`

**Fichiers** :
- `app/Domain/Inventory/Actions/CreateStockTransferAction.php` (l.112-142) : `"{$transferUuid}-OUT"` → `Uuid::uuid7()->toString()` ; générer un ID unique par ligne
- `app/Domain/Purchasing/Actions/CreateGoodsReceiptAction.php` (l.89-103) : idem

**Acceptance** : la contrainte unique DB ne déduplique plus toutes les lignes d'un transfert en une seule.

---

### T10 — Brancher l'audit sur Folio, FolioCharge, ReservationLine

**Fichier** : `app/Providers/DomainServiceProvider.php` (l.130-202)

**Correctif** : ajouter dans `AUDITED_MODELS` :
```php
\App\Domain\Folio\Models\Folio::class,
\App\Domain\Folio\Models\FolioCharge::class,
\App\Domain\Reservation\Models\ReservationLine::class,
```

**Acceptance** : `INSERT INTO audit_logs` se déclenche à `Folio::created`, `FolioCharge::created`, `ReservationLine::updated`.

---

### T11 — Ajouter la colonne `idempotency_key` sur folios

**Nouvelle migration** : `2026_08_01_000003_add_idempotency_key_to_folios.php`

```php
Schema::table('folios', function (Blueprint $t) {
    $t->string('idempotency_key', 64)->nullable()->unique();
});
```

**Modèle `Folio.php`** : ajouter `idempotency_key` à `$fillable`.  
**Action `OpenFolioAction.php`** (l.35-41) : chercher d'abord par `idempotency_key` avant `reservation_id`.

**Acceptance** : un 2e check-in avec le même `idempotency_key` ne crée pas de doublon.

---

### T12 — Aligner `CreateInvoiceAccountingAction` sur les noms de champs Invoice

**Fichier** : `app/Domain/Accounting/Actions/GenerateInvoiceAccountingAction.php` (l.28-45)

**Correctif** : remplacer `$invoice->total_amount` → `$invoice->total`, `$invoice->tax_amount` → `$invoice->tax_total`. Convertir en centimes (`$invoice->total * 100`).

**Acceptance** : un listener `PostInvoiceAccountingEntry` peut lire les montants sans crash.

---

### T13 — Mapper les exceptions domain en codes HTTP stables

**Fichier** : `bootstrap/app.php` (l.97-285)

Ajouter les mappings :
```php
\App\Domain\Folio\Exceptions\FolioNotBalancedException::class => 409,
\App\Domain\Folio\Exceptions\FolioAlreadyClosedException::class => 409,
\App\Domain\Pos\Exceptions\InvalidLineTransitionException::class => 409,
\App\Domain\Room\Exceptions\RoomNotAssignableException::class => 422,
\App\Domain\Inventory\Exceptions\InsufficientStockException::class => 422,
\App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException::class => 422,
```

**Acceptance** : `CheckInOutContractTest.php:173, 208` peut être resserré à `assertStatus(409)` ou `422` au lieu de `500`.

---

### T14 — Ajouter `stock_item_id` à `$fillable` sur `PosItem`

**Fichier** : `app/Domain/Pos/Models/PosItem.php` (l.49-53)

**Correctif** : ajouter `'stock_item_id'` au tableau `$fillable`.

**Acceptance** : `POST /pos/items` avec `stock_item_id` accepte la valeur et la persiste.

---

## Effort total

| Ticket | Estimation |
|---|---|
| T1 — Events POS | 1h |
| T2 — Events Inventory | 1h |
| T3 — Events Billing | 1h |
| T4 — DTOs POS | 3h |
| T5 — FormRequests | 2h |
| T6 — Colonnes deleted_at | 2h |
| T7 — establishment_id Inventory | 2h |
| T8 — Template PDF | 1h |
| T9 — UUID stock_operation_id | 1h |
| T10 — Audit Folio/Lines | 0.5h |
| T11 — idempotency_key folios | 1h |
| T12 — Champs Invoice accounting | 1h |
| T13 — Mapping exceptions | 2h |
| T14 — PosItem fillable | 0.25h |
| **Total** | **~18h (≈ 2.5 jours)** |

---

## Livrables

- 1 commit par ticket (14 commits) sur branche `hotfix/sprint-hf1-runtime-critical`
- 3 nouvelles migrations :
  - `2026_08_01_000001_add_missing_deleted_at_columns.php`
  - `2026_08_01_000002_add_establishment_id_to_inventory_lines.php`
  - `2026_08_01_000003_add_idempotency_key_to_folios.php`
- 6 nouveaux FormRequests
- 3 nouveaux events Billing
- 5 events POS + 6 events Inventory corrigés
- 4 DTOs POS alignés

---

## Tests de non-régression

Avant chaque commit :
```bash
php -l <fichier_modifié>
vendor/bin/pest tests/Feature/Api/V1/Pos/PosContractTest.php
vendor/bin/pest tests/Feature/Api/V1/Billing/
vendor/bin/pest tests/Feature/Api/V1/Reservation/CheckInOutContractTest.php
vendor/bin/pest tests/Architecture/ArchitectureTest.php
```

---

## Risques résiduels après HF1

- Le flux POS → Stock reste async best-effort (compensation à faire dans Sprint HF2)
- Les paiements Folio restent cassés (POST `/billing/payments` ne crée pas `folio_payments`) — Sprint HF2
- Pas d'idempotence sur les paiements Billing — Sprint HF2
- Pas de garantie d'idempotence sur les POS sales (open/add/settle) — Sprint HF2
- Le multi-folios, les night audits, le room charge automatique restent à traiter — Sprint M2
- Pas de transaction globale dans CheckInOutController — Sprint HF1bis
- Pas d'audit sur Folio/FolioCharge — corrigé dans ce sprint (T10)
- Pas de génération automatique de facture au check-out — Sprint M2
- Pas de room charge automatique au check-in — Sprint M2
- Pas de night audit — Sprint M2

---

## Lien avec les autres sprints

- **Sprint HF1bis** (Check-in/out) — peut être exécuté en parallèle ou juste après
- **Sprint HF2** (Compensation + idempotence paiement) — bloqué par HF1
- **Sprint M2** (Fonctionnalités hôtelières : night audit, room charge, taxes) — bloqué par HF1+HF1bis+HF2
