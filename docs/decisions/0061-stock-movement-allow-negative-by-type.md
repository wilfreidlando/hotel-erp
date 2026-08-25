# ADR-0061 — Extension de `allow_negative` par type de mouvement (M34 audit, lot G)

- **Statut** : Accepté
- **Date** : 2026-08-24
- **Décideurs** : Lead dev backend / Lead dev frontend
- **Contexte** : ADR-0029 §5 n'autorisait `allow_negative` qu'au flux
  POS, pour ne pas bloquer un service en cuisine. L'audit du module
  stocks (chantier du 24 août 2026) a relevé que la **maintenance**
  et le **housekeeping** étaient raccordés via les listeners
  ADR-0029 §9 mais que `RecordStockMovementAction` rejetait
  toujours une sortie qui dépassait `quantity_on_hand`, ce qui
  contredisait **M34-18** (« une rupture ne bloque jamais un service
  ou une vente : elle alerte »).

## Décision

### 1. Table `establishment_inventory_settings`

Chaque établissement dispose d'une ligne de configuration portant
un booléen par type de mouvement de sortie (`allow_negative_*`). La
table est scopée par `establishment_id` (ADR-0002) et renforcée par
RLS.

```sql
CREATE TABLE establishment_inventory_settings (
    id UUID PRIMARY KEY,
    establishment_id UUID NOT NULL,
    allow_negative_purchase_receipt BOOLEAN DEFAULT TRUE,
    allow_negative_sale_consumption BOOLEAN DEFAULT TRUE,
    allow_negative_minibar_consumption BOOLEAN DEFAULT FALSE,
    allow_negative_maintenance_consumption BOOLEAN DEFAULT FALSE,
    allow_negative_room_service_consumption BOOLEAN DEFAULT FALSE,
    allow_negative_housekeeping_consumption BOOLEAN DEFAULT FALSE,
    allow_negative_wastage BOOLEAN DEFAULT FALSE,
    allow_negative_return_to_supplier BOOLEAN DEFAULT FALSE,
    inventory_variance_justification_threshold NUMERIC(12,3) DEFAULT 0,
    created_at TIMESTAMP, updated_at TIMESTAMP,
    UNIQUE (establishment_id)
);
```

### 2. Politique par défaut

| Type | allow_negative par défaut | Justification |
|---|---|---|
| PURCHASE_RECEIPT | `true` | Entrée — la négativité n'a pas de sens, on autorise par symétrie |
| SALE_CONSUMPTION | `true` | ADR-0029 §5 — le POS ne doit jamais bloquer une vente |
| MINIBAR_CONSUMPTION | `false` | Établissement peut opt-in |
| MAINTENANCE_CONSUMPTION | `false` | Établissement peut opt-in (M34-18) |
| ROOM_SERVICE_CONSUMPTION | `false` | Établissement peut opt-in |
| HOUSEKEEPING_CONSUMPTION | `false` | Établissement peut opt-in (M34-18) |
| WASTAGE | `false` | Une perte ne crée pas un stock négatif |
| RETURN_TO_SUPPLIER | `false` | Cohérent avec M34-7 (jamais négatif par écritures concurrentes) |
| INVENTORY_ADJUSTMENT | toujours autorisé | Permet de réconcilier le physique |

### 3. Comportement de `RecordStockMovementAction`

Pour toute sortie (`quantity < 0`) dépassant `quantity_on_hand`,
trois cas dans l'ordre :

1. `INVENTORY_ADJUSTMENT` → accepté sans condition.
2. Le flag `allow_negative_<type>` est `true` → accepté, un événement
   `StockOutOfStock` est émis pour notifier le manager.
4. Sinon → `InsufficientStockException` qui annule la transaction
   appelante.

### 4. API et UI

`GET /establishment/inventory/settings` retourne la ligne.
`PATCH /establishment/inventory/settings` met à jour les flags (RBAC :
`director`).

L'écran de configuration est intégré à `inventory/settings` (à
livrer dans le chantier M34 lot G des écrans, hors-périmètre de
cette première version).

## Conséquences

- ✅ M34-18 respecté pour maintenance et housekeeping après opt-in.
- ✅ ADR-0029 §5 conservé comme politique par défaut pour le POS.
- ⚠️ Le stock négatif **reste un état transitoire** qui doit être
  soldé par un inventaire (M34-12). L'UI doit mettre en évidence les
  articles en stock négatif via `StockOutOfStock`.
- ⚠️ Le directeur financier reste l'arbitre des écarts significatifs
  (M34 §Rôles et permissions).