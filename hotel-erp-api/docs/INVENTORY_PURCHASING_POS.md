# Inventory (M34) + Purchasing (M33) + POS (M19) renforcé

## Périmètre

Livré en une passe :
- **Inventaire physique complet** : entrepôts, articles, mouvements, inventaires, transferts, valorisation
- **Achats** : fournisseurs, demandes, BC, réceptions, factures, rapprochement 3-way
- **POS renforcé** : KDS multi-stations, split-bill, transfer-table, merge, cash session, Z report

## Architecture

### Modular Monolith Hexagonal (Vol. 3 §4)

```
app/Domain/Inventory/    # ADR-0027 — bounded context isolé
├── Actions/             # Single-purpose business actions
├── Events/              # Domain events (couplage inter-bounded)
├── Models/              # Eloquent + BelongsToTenant + ObservesAuditable
├── Services/            # StockConsumptionService, StockValuationService
├── Enums/               # WarehouseKind, StockMovementType, etc.
└── Exceptions/          # InsufficientStockException, etc.

app/Domain/Purchasing/   # ADR-0028 — bounded context isolé
├── Actions/
├── Events/
├── Models/
├── Enums/
└── Exceptions/
```

### Règles d'inviolabilité (testées par Pest)

| Règle | Test |
|---|---|
| Une `PosSaleLine` avec `station=BAR` ne décrémente QUE les entrepôts `kind=BAR` | `tests/Unit/Inventory/BarKitchenSegregationTest.php` |
| Une `PosSaleLine` avec `station=KITCHEN` ne décrémente QUE les entrepôts `kind=KITCHEN` | (idem) |
| Chaque `StockMovement` est idempotent sur `stock_operation_id` | `RecordStockMovementActionTest::is_idempotent_on_stock_operation_id` |
| Un inventaire validé ne peut plus être édité | `InventoryCountTest::refuses_to_edit_a_validated_count` |
| Un transfert source == target est rejeté | `StockTransferActionTest` |
| 3-way match FAIL → status DISPUTED, paiement bloqué | `PurchaseCycleTest::marks_invoice_as_DISPUTED` |

## Couplage POS ↔ Stock (ADR-0029)

```
PosSaleSettled
    ↓ (event listener, queue: stock-decrement)
DecrementStockFromPosSaleListener
    ↓ pour chaque ligne avec stock_item_id:
    ↓   1. resolveTargetWarehouse(station) → warehouse BAR ou KITCHEN
    ↓   2. createMovement(SALE_CONSUMPTION, -qty, warehouse_id)
    ↓   3. snapshot cost_of_goods_sold on line
```

Tous les entrepôts par défaut sont créés au seed (`DefaultWarehouseSeeder`) :
- KITCHEN-MAIN
- BAR-MAIN
- TECHNIQUE-MAIN
- ECONOMAT (générique)

## Couplage Minibar ↔ Stock

```
MinibarConsumptionDeclared
    ↓
DecrementStockFromMinibarListener
    ↓ resolveTargetWarehouse('MINIBAR') → entrepôt MINIBAR_STOCK
    ↓ createMovement(MINIBAR_CONSUMPTION, -qty)
```

## Couplage Achats ↔ Stock

```
GoodsReceiptValidated
    ↓
CreateGoodsReceiptAction (intégré directement)
    ↓ pour chaque ligne acceptée:
    ↓   createMovement(PURCHASE_RECEIPT, +qty, warehouse_id)
    ↓   update PurchaseOrder.quantity_received
    ↓   transition PO → PARTIALLY_RECEIVED | FULLY_RECEIVED
```

## Endpoints API

### Inventory
| Méthode | Route | Description |
|---|---|---|
| GET/POST | `/api/v1/inventory/warehouses` | CRUD entrepôts |
| GET/POST | `/api/v1/inventory/items` | CRUD catalogue |
| GET | `/api/v1/inventory/items-needing-reorder` | Dashboard |
| GET | `/api/v1/inventory/items/{id}/levels` | Niveaux par warehouse |
| GET | `/api/v1/inventory/items/{id}/movements` | Historique |
| POST | `/api/v1/inventory/movements` | Enregistrer un mouvement |
| GET/POST | `/api/v1/inventory/transfers` | Transferts inter-warehouse |
| GET/POST | `/api/v1/inventory/inventory-counts` | Sessions inventaire |
| POST | `/api/v1/inventory/inventory-counts/{id}/lines` | Saisie lignes |
| POST | `/api/v1/inventory/inventory-counts/{id}/validate` | Validation manager |
| GET | `/api/v1/inventory/valuation` | Valorisation AVG_COST |
| GET | `/api/v1/inventory/dashboard` | KPIs |

### Purchasing
| Méthode | Route | Description |
|---|---|---|
| GET/POST | `/api/v1/purchasing/suppliers` | Annuaire |
| GET/POST | `/api/v1/purchasing/purchase-requests` | Demandes |
| POST | `/api/v1/purchasing/purchase-requests/{id}/approve` | Workflow |
| POST | `/api/v1/purchasing/purchase-requests/{id}/convert-to-po` | DA → BC |
| GET/POST | `/api/v1/purchasing/purchase-orders` | BC |
| POST | `/api/v1/purchasing/purchase-orders/{id}/send` | Envoi fournisseur |
| GET/POST | `/api/v1/purchasing/goods-receipts` | Réceptions |
| GET/POST | `/api/v1/purchasing/supplier-invoices` | Factures |
| POST | `/api/v1/purchasing/supplier-invoices/{id}/three-way-match` | 3-way |
| POST | `/api/v1/purchasing/supplier-invoices/{id}/approve` | Approbation |
| POST | `/api/v1/purchasing/supplier-invoices/{id}/pay` | Paiement |

### POS renforcé (PR8)
| Méthode | Route | Description |
|---|---|---|
| GET | `/api/v1/pos/sales` | Liste multivent |
| POST | `/api/v1/pos/sales/{id}/split` | Split-bill |
| POST | `/api/v1/pos/sales/{id}/transfer-table` | Changer table |
| POST | `/api/v1/pos/sales/{targetId}/merge/{pivotId}` | Fusionner |
| GET | `/api/v1/pos/kitchen/tickets?station=` | KDS |
| POST | `/api/v1/pos/kitchen/tickets/{lineId}/bump` | Avancer statut |
| GET/POST | `/api/v1/pos/cash-session/current` | Session caisse |
| POST | `/api/v1/pos/cash-session/open` | Fond de caisse |
| POST | `/api/v1/pos/cash-session/{id}/close` | Clôture |
| GET | `/api/v1/pos/cash-session/{id}/z-report` | Z report |

## Démarrage rapide

```bash
# Migrations
php artisan migrate

# Seed
php artisan db:seed

# Lancer les tests Pest
php artisan test

# Unit tests seulement
./vendor/bin/pest --group=unit

# Tests Inventory + Purchasing + Bar/Kitchen segregation
./vendor/bin/pest tests/Unit/Inventory tests/Unit/Domain/Inventory tests/Unit/Domain/Purchasing
```

## Idempotence offline

Chaque `StockMovement` porte un `stock_operation_id` (UUID v7 côté client). Le serveur upsert sur cet id : pas de double décrément en cas de retry (cf. ADR-0003 + ADR-0004).

```php
RecordStockMovementInput(
    stock_operation_id: $uuid, // client-generated
    quantity: '-5',
    ...
);
```

## Modes dégradés

| Mode | Comportement |
|---|---|
| `INSUFFICIENT_STOCK` (défaut) | rollback transaction POS, sale annulée |
| `allow_negative=true` (V1=V1) | mouvement négatif accepté, `StockOutOfStock` event émis, manager notifié |

## Hors-scope V1

- Lots + péremption avancée (UI table existe)
- Multi-devises valorisation
- Forecasting demande (M42 IA)
- App scan code-barres mobile
- EDI fournisseurs (M5)

## Liens

- ADR-0027 : `docs/decisions/0027-inventory-bounded-context.md`
- ADR-0028 : `docs/decisions/0028-purchasing-bounded-context.md`
- ADR-0029 : `docs/decisions/0029-stock-coupling-pos-minibar-maintenance.md`
- Matrice d'intégration : `docs/modules/integration-matrix.md`
