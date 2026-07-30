# ADR-0027 — Bounded Context Inventory (Module 34) — Modèle multi-magasins

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Lead dev backend / Lead dev frontend
- **Contexte** : Module 34 — Stocks du cahier des charges Volume 2 (§M34). C'est le module dont **dépendent** M17 (Minibar), M19 (POS), M20 (Room Service), M16 (Maintenance), M33 (Achats). Implémenter le stock sans ce contrat, c'est déléguer aux modules consommateurs la logique de calcul — incompatible avec l'architecture hexagonale.

## Décision

### 1. Bounded context isolé : `app/Domain/Inventory/`

Tous les modèles, Actions, Events, Policies, Services vivent sous `app/Domain/Inventory/`. Aucun autre bounded context n'écrit directement dans les tables de ce domaine — il passe par les **Actions** ou écoute les **Domain Events**.

### 2. Multi-magasins strict

Un `StockItem` peut exister dans **N entrepôts** via la table d'association `stock_levels` (clé unique composée `stock_item_id + warehouse_id`). Les niveaux sont calculés en **SOMME des mouvements**, jamais stockés en valeur absolue — un compteur `quantity_on_hand` est mis à jour de manière transactionnelle, mais sa vérité de référence est la somme signée des `stock_movements`.

### 3. Entrepôts catégorisés

`stock_warehouses.kind` ∈ `KITCHEN | BAR | PASTRY | ECONOMAT | TECHNIQUE | MINIBAR_STOCK | OTHER`.

**Règle d'inviolabilité** (ADR opposable) : **un `PosItem` ne peut décrémenter que l'entrepôt dont le `kind` correspond à la `station` de la ligne** (BAR → entrepôt BAR, KITCHEN → entrepôt KITCHEN). Cette règle est testée par Pest Arch.

### 4. Décrémentation par les consommateurs via Domain Events

Les modules externes (M17, M19, M20, M16) **ne touchent jamais** `stock_movements` directement. Ils :
- Soit publient un événement que `Inventory` écoute (`PosSaleSettled` → `DecrementStockListener`).
- Soit invoquent une **Action publique** (`RecordStockMovementAction::execute(...)`).

### 5. Idempotence offline

Chaque mouvement porte un `stock_operation_id` (= UUID v7 client-side). Le serveur upsert sur cet id : pas de double décrément en cas de retry. Cf. ADR-0003 + ADR-0004.

### 6. Valorisation

Méthode par défaut : **AVG_COST** (coût moyen pondéré). Calcul à chaque `PURCHASE_RECEIPT` :

```
new_average_cost = (qty_on_hand × old_avg_cost + qty_received × unit_cost) / (qty_on_hand + qty_received)
```

FIFO / LIFO sont prévus en V2 (table existe, méthodes à implémenter).

### 7. Schéma cible

| Table | Rôle |
|---|---|
| `stock_warehouses` | Entrepôts physiques (code, kind, address, is_active) |
| `stock_item_categories` | Hiérarchique : FOOD / BEVERAGE / CONSUMABLE / SPARE_PART / LINEN / OTHER |
| `stock_items` | Catalogue articles (sku, unit, cost_price, tax_id, default_warehouse_id, reorder_threshold, valuation_method) |
| `stock_levels` | Niveau par (item, warehouse) — qty_on_hand, qty_reserved, average_cost |
| `stock_movements` | Journal append-only — type, signed qty, source_type/source_id, stock_operation_id |
| `stock_inventory_counts` | Sessions d'inventaire (status, started_by, validated_by) |
| `stock_inventory_count_lines` | Lignes de comptage (theoretical_qty, counted_qty, variance) |
| `stock_transfers` | Transferts inter-warehouse |
| `stock_lot_movements` | Lots optionnels (active si stock_item.track_lots=true) |

### 8. Domain Events émis

| Event | Payload |
|---|---|
| `StockMovementRecorded` | movement_id, establishment_id, stock_item_id, warehouse_id, type, quantity_signed, source_type, source_id |
| `StockLevelLow` | stock_item_id, warehouse_id, current_qty, threshold |
| `StockLevelCritical` | idem + ratio |
| `StockOutOfStock` | stock_item_id, warehouse_id |
| `InventoryCountStarted` | count_id, warehouse_id, started_by |
| `InventoryCountValidated` | count_id, total_variance_cost, validated_by |
| `StockTransferCompleted` | transfer_id, source_warehouse_id, target_warehouse_id, total_cost |

### 9. Sécurité

- **Toutes** les tables : RLS activé, policy `tenant_isolation` (cf. ADR-0002).
- `StockItemPolicy` : lecture pour tout rôle établissement, écriture réservée `stock_manager + admin`.
- `InventoryCountPolicy` : validation = `manager + admin` (engage la valeur).
- `StockTransferPolicy` : `complete` seulement si le `source_warehouse_id` et `target_warehouse_id` appartiennent à l'établissement courant.

### 10. Hors-scope V1

- Lots + péremption avancée (UI reportera, table existe).
- Multi-devises évaluation stock.
- Forecasting demande (IA = M42).
- App mobile scan code-barres.

## Conséquences

- ✅ Couplage explicite entre POS/Minibar/Maintenance/Achats via événements.
- ✅ Calcul de marge, démarque inconnue, taux de rotation triviaux (vues matérialisées futures).
- ✅ Multi-magasins avec ségrégation stricte BAR vs KITCHEN.
- ⚠️ Tables volumineuses en croissance — partition + ré-index à prévoir à 10⁶+ lignes/mois par établissement.
- ⚠️ Tests obligatoires de la règle BAR↔KITCHEN (Pest Arch).

## Liens

- ADR-0002 (multi-tenant isolation)
- ADR-0003 (UUID v7)
- ADR-0004 (Lamport clock)
- ADR-0005 (format API response)
- ADR-0028 (Achats)
- ADR-0029 (Couplage Stock ↔ POS/Minibar/Maintenance)
