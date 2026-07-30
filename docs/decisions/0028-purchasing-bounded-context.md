# ADR-0028 — Module Achats (Module 33) — Cycle d'approbation et rapprochement 3-way

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Lead dev backend / Lead dev frontend
- **Contexte** : Module 33 — Achats. Le cycle achat commence par une demande interne, se traduit par un bon de commande fournisseur, reçoit la marchandise, puis fait l'objet d'un rapprochement avec la facture avant paiement. Le rapprochement 3-way (commande + réception + facture) est le contrôle anti-fraude et anti-erreur de saisie fondamental. Sans ce contrôle, la comptabilité (M32) sera polluée.

## Décision

### 1. Bounded context isolé : `app/Domain/Purchasing/`

Suit les mêmes règles que ADR-0027 (Inventory) : aucun autre module n'écrit dans les tables achats. Les intégrations passent par Actions ou événements.

### 2. Cycle de vie principal

```
PurchaseRequest (DRAFT)
       ↓ submit
PurchaseRequest (PENDING_APPROVAL)
       ↓ approve (via Workflow M6 ou RoleThreshold)
PurchaseRequest (APPROVED)
       ↓ convert-to-po
PurchaseOrder (DRAFT)
       ↓ submit + approve
PurchaseOrder (APPROVED)
       ↓ send-to-supplier
PurchaseOrder (SENT) ← email fournisseur automatique + PDF
       ↓ receive goods
GoodsReceipt (RECEIVED)
       ↓ validate
GoodsReceipt (VALIDATED) -- écrit PURCHASE_RECEIPT côté Inventory
       ↓ invoice arrives
SupplierInvoice (PENDING_MATCH)
       ↓ three-way-match
SupplierInvoice (THREE_WAY_MATCHED) ou (DISPUTED)
       ↓ approve
SupplierInvoice (APPROVED)
       ↓ pay
SupplierInvoice (PAID) -- M32 (Comptabilité) à venir
```

### 3. Rapprochement 3-way

À la création d'une `SupplierInvoice`, le serveur exécute la `PerformThreeWayMatchAction` :

```
For each line of the SupplierInvoice:
  PO line quantity_ordered vs GoodsReceipt.quantity_received vs Invoice line.qty
  PO line.unit_cost vs Invoice line.unit_cost
  totals: PO total vs Receipt total vs Invoice total

Tolerances (configurable par établissement):
  - qty_tolerance_pct = 0 (par défaut — stricte)
  - cost_tolerance_pct = 2 (par défaut — 2% d'écart toléré)
  - total_tolerance_amount = 5.00 EUR

If any tolerance exceeded → DISPUTED (locked, payment forbidden)
If all OK → THREE_WAY_MATCHED
```

### 4. Auto-création de demande d'achat

Si configuré (`purchasing.auto_reorder_enabled = true`), un listener sur `StockLevelLow` peut automatiquement créer une `PurchaseRequest` :
- Quantité suggérée = `stock_item.reorder_qty` ou `(stock_item.max_stock - current_qty)`.
- Pré-fournisseur = `stock_item.default_supplier_id` si renseigné.

### 5. Intégration Inventory

À la validation d'un `GoodsReceipt` :
- Pour chaque ligne acceptée → `StockMovement` type `PURCHASE_RECEIPT` (qty +, cost fourni).
- Mise à jour de `stock_levels.quantity_on_hand` + `average_cost`.
- Le `stock_item.cost_price` est sync sur la dernière valeur reçue.

### 6. Schéma cible

| Table | Rôle |
|---|---|
| `suppliers` | Fournisseurs (code, contact, payment_terms, currency) |
| `purchase_requests` | Demandes internes (workflow M6, status, requested_by) |
| `purchase_request_lines` | Lignes de demande (stock_item_id, qty, estimated_cost) |
| `purchase_orders` | Bons de commande (supplier_id, status, totals) |
| `purchase_order_lines` | Lignes BC (stock_item_id, qty_ordered, unit_cost, qty_received) |
| `goods_receipts` | Réceptions (po_id, received_by, delivery_note_ref) |
| `goods_receipt_lines` | Lignes de réception (po_line_id, qty_received, accepted, refused_qty) |
| `supplier_invoices` | Factures fournisseur (po_id, three-way match status) |

### 7. Domain Events émis

| Event | Payload |
|---|---|
| `SupplierCreated` | supplier_id |
| `PurchaseRequestSubmitted` | request_id, amount, requester_id |
| `PurchaseRequestApproved` | request_id, approver_id |
| `PurchaseRequestRejected` | request_id, reason |
| `PurchaseOrderApproved` | po_id, total, supplier_id |
| `PurchaseOrderSent` | po_id, supplier_id, sent_at |
| `GoodsReceived` | receipt_id, po_id, total |
| `GoodsReceiptValidated` | receipt_id, validated_by, total_received_items |
| `SupplierInvoiceCreated` | invoice_id, supplier_id, total |
| `ThreeWayMatched` | invoice_id, totals{PO, Receipt, Invoice} |
| `ThreeWayMatchFailed` | invoice_id, variances |
| `SupplierInvoiceDisputed` | invoice_id, reason |

### 8. Sécurité

- **Toutes** les tables : RLS activé.
- `SupplierPolicy` : visible par staff achat + finance + admin.
- `PurchaseRequestPolicy` : `view` par demandeur + manager + admin ; `approve` par manager + admin.
- `PurchaseOrderPolicy` : `approve` par manager + admin.
- `SupplierInvoicePolicy` : `view + approve` par finance + admin uniquement.
- `approve` partout = traçabilité audit (ADR-0007).

### 9. Hors-scope V1

- EDI fournisseurs (M5 Integration).
- Multi-devises (relevé en devise document mais stock valorisé en devise établissement).
- Workflow d'approbation multi-niveaux custom (utilise M6 Workflow générique).
- Signature électronique des BC (V2).

## Conséquences

- ✅ Contrôle financier en amont (3-way match).
- ✅ Intégrité Inventaire ↔ Achats garantie (transaction atomique).
- ✅ Workflow d'approbation réutilisable via M6.
- ⚠️ Tables volumineuses en croissance — partition à 10⁶+ lignes/mois par établissement.
- ⚠️ Tests obligatoires du 3-way match (cas limites : 0.01 EUR d'écart, livraison partielle, etc.).

## Liens

- ADR-0002 (multi-tenant isolation)
- ADR-0007 (audit logs)
- ADR-0010 (jobs/queues)
- ADR-0027 (Inventory)
- ADR-0029 (Couplage Stock)
