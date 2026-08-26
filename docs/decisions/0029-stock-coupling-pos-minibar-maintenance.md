# ADR-0029 — Couplage Stock ↔ POS/Minibar/Maintenance — Décrémentation au settle

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Lead dev backend / Lead dev frontend
- **Contexte** : Les modules M17 (Minibar), M19 (POS Restaurant/Bar), M16 (Maintenance) consomment du stock. Le pattern de couplage et le moment de la décrémentation déterminent la fiabilité de l'inventaire. Trois options évaluées : (1) à la création de la ligne, (2) à l'envoi en cuisine/bar (send-to-kitchen), (3) à l'encaissement (settle). L'option (3) est retenue par décision utilisateur.

## Décision

### 1. Moment de la décrémentation

| Source | Événement déclencheur | Action exécutée |
|---|---|---|
| Vente POS (M19) | `PosSaleSettled` | `RecordStockMovementAction` pour chaque ligne marquée `stock_item_id IS NOT NULL`, type `SALE_CONSUMPTION`, cible = entrepôt résolu par station |
| Minibar (M17) | `MinibarConsumptionDeclared` | `RecordStockMovementAction` pour chaque ligne, type `MINIBAR_CONSUMPTION`, cible = `MINIBAR_STOCK` warehouse |
| Room Service (M20) | `RoomServiceOrderSettled` (émis par le SettlementService — ADR-0062, chantier du 25 août 2026) | `DecrementStockFromRoomServiceListener` (PR #3.2 de la série Settlement) : pour chaque ligne dont l'item a un `stock_item_id` non null, type `ROOM_SERVICE_CONSUMPTION`, cible = entrepôt résolu par station (BAR/KITCHEN/etc.). Même règle d'idempotence que POS (`stock_operation_id` = `room_service:{orderId}:line:{lineId}`). |
| Maintenance (M16) | `MaintenanceTicketResolved` | `RecordStockMovementAction` pour chaque `consumed_part`, type `MAINTENANCE_CONSUMPTION`, cible = `TECHNIQUE` warehouse |

### 2. Pourquoi `settle` et pas `send-to-kitchen`

**Avantages du settle** :
- Cohérence comptable : la décrémentation suit l'argent. Pas de décrément fantôme pour une vente annulée.
- Idempotence naturelle : un POS settle est idempotent (closed + posted). Un send-to-kitchen peut être rejoué par erreur.
- Offline-first compatible : le settle est l'événement de consolidation. Le recalcul côté backend au sync est déterministe.

**Tradeoffs assumés** :
- Si un plat est préparé mais jamais payé : écart stock ↔ stock physique. Détecté à l'inventaire périodique.
- Si plusieurs serveurs saisissent le même ordre (multivente), la première décrémentation gagne (idempotence via `stock_operation_id`).

### 3. Résolution de l'entrepôt cible

```
resolveTargetWarehouse(PosSaleLine line):
  if line.station is not null:
    return StockWarehouse.findBy(establishment_id, kind = STATION_TO_KIND(line.station))
    // station="BAR" → kind="BAR"
    // station="KITCHEN" → kind="KITCHEN"
    // station="PASTRY" → kind="PASTRY"
    // station="BARISTA" → kind="BAR"
  if line.item.stock_item_id is null:
    return null  // item not stocked, skip
  return line.item.stock_item.default_warehouse_id
```

Si `resolveTargetWarehouse` retourne `null` pour une ligne avec `stock_item_id` non null → `InsufficientStockException` avec code `STOCK_WAREHOUSE_NOT_CONFIGURED`.

### 4. Idempotence

Chaque `StockMovement` porte un `stock_operation_id` unique (= UUID v7 = `pos_sale.id + "-" + line.id` pour le POS, etc.). Le serveur **upsert** sur cet id. Pas de décrément en double.

### 5. Insuffisance de stock

Si la décrémentation demande plus que `quantity_on_hand` :
- **Comportement par défaut** : `InsufficientStockException` → rollback de la transaction POS.
- **Mode dégradé configurable** (`stock.allow_negative = true` pour V1=POS uniquement) : le mouvement est accepté, balance devient négatif, **un événement `StockOutOfStock` est émis** pour notification immédiate manager.

> ⚠️ En V1, le mode dégradé est autorisé pour ne pas bloquer un service en cuisine. Le manager doit valider les écarts via l'écran `Inventory > Negative stock`.

### 6. Ségrégation BAR ↔ KITCHEN

**Règle d'inviolabilité** (testée par Pest Arch) :
- Une `PosSaleLine` avec `station="BAR"` génère TOUJOURS un mouvement sur un entrepôt `kind="BAR"`.
- Une `PosSaleLine` avec `station="KITCHEN"` génère TOUJOURS un mouvement sur un entrepôt `kind="KITCHEN"`.
- **Aucun** mouvement "cross-kind" n'est toléré (un service bar ne peut pas décrémenter le stock cuisine).

### 7. Event-driven

Les listeners qui décrémentent sont **impatients** (run inline) car :
- La décrémentation doit être synchronisée avec la transaction POS.
- Le calcul de coût margin (`COGS`) doit être immédiat.
- Aucune perte d'événement acceptable (sinon, écart stock permanent).

Les listeners **en queue** (via Horizon) sont :
- `CheckReorderThresholdListener` (envoi notification `StockLevelLow`).
- `NotifyLowStockListener` (mail + Reverb).
- `BroadcastStockChangeReverb` (UI managers temps réel).

### 8. Synchronisation offline (PowerSync)

- **POS** : reste offline-first (déjà en place). Le settle POS en queue offline → à la reconnexion, recalcul côté backend garanti par `stock_operation_id`.
- **Stock** : reste **online-only** en V1. Justification : risque de double décrément offline trop élevé. Les users terrain (réception, bar, restaurant) ne consultent PAS directement les niveaux de stock — c'est l'écran back-office `Inventory > Dashboard`.

### 9. Domain Events côté Inventory

(Listeners à câbler dans `app/Listeners/Inventory/`)

| Event Source | Action Inventory |
|---|---|
| `PosSaleSettled` | `DecrementStockFromPosSaleListener` |
| `MinibarConsumptionDeclared` | `DecrementStockFromMinibarListener` |
| `MaintenanceTicketResolved` | `DecrementStockFromMaintenanceListener` |
| `RoomServiceOrderCompleted` | `DecrementStockFromRoomServiceListener` |
| `GoodsReceiptValidated` | `RecordPurchaseReceiptListener` (vérification déjà faite dans Action, listener = pour cache invalidation) |
| `InventoryCountValidated` | `ApplyInventoryAdjustmentsListener` (déjà dans Action) |

## Conséquences

- ✅ Séparation des responsabilités : les modules M17/M19/M20/M16 ne connaissent pas le schéma stock.
- ✅ Idempotence garantie par `stock_operation_id`.
- ✅ Ségrégation BAR ↔ KITCHEN stricte.
- ✅ Compatible offline-first POS existant.
- ⚠️ Mode dégradé (`allow_negative`) introduit un état temporaire à reconcilier — UI dédiée.
- ⚠️ Tests obligatoires de la résolution de warehouse + règles d'inviolabilité.

## Liens

- ADR-0002 (multi-tenant)
- ADR-0003 (UUID v7)
- ADR-0004 (Lamport)
- ADR-0027 (Inventory)
- ADR-0028 (Purchasing)
