# Sprint C4 — M32 Comptabilité

> **Phase** : C (Modules manquants)
> **Effort** : 10 jours-homme
> **Module CDC** : M32 (Comptabilité générale)
> **Dépendances** : A ✅, B3 ✅ (facturation stable)
> **Status** : ⬜ Pending

## Objectif

Construire le module Comptabilité (M32) : journal comptable, grand livre, lettrage, balances, export FEC (Fichier des Écritures Comptables, obligatoire en France).

## Tâches

### C4.1 — Plan comptable (1 h)

Table `chart_of_accounts` : id, establishment_id, code (ex: 706000), label, type (ASSET/LIABILITY/INCOME/EXPENSE/EQUITY), parent_id.

Seeder avec le plan comptable général français (PCG).

### C4.2 — Écritures comptables (2 h)

Table `accounting_entries` : id, establishment_id, journal_id, account_id, debit_cents, credit_cents, date, document_ref, label, validated, fiscal_year, fiscal_month.

Table `accounting_journals` : id, establishment_id, code (VE/AC/BA/etc.), label, type (SALES/PURCHASES/BANK/CASH/OD).

### C4.3 — Génération automatique des écritures (3 h)

Listeners qui transforment les events métier en écritures :
- `InvoiceIssued` → débit 411 (client) / crédit 706 (vente) + 4457 (TVA collectée)
- `PaymentReceived` → débit 512 (banque) / crédit 411
- `PurchaseInvoiceReceived` → débit 607 (achat) + 4456 (TVA déductible) / crédit 401 (fournisseur)
- `GoodsReceipt` → débit 31X (stock) / crédit 603X (variation stock)
- `PayrollGenerated` → débit 64X (salaires) / crédit 421 (personnel)

### C4.4 — Grand livre + Balance (1.5 h)

Endpoints :
- `GET /accounting/general-ledger?account_id=X&from=DATE&to=DATE`
- `GET /accounting/trial-balance?fiscal_year=YEAR`
- `GET /accounting/journal/{id}?from=DATE&to=DATE`

### C4.5 — Lettrage (1 h)

Table `accounting_letterings` : id, account_id, entry_id, matched_at, partial, residual_cents.

Action `LettrageAction` qui matche débits et crédits sur le même compte et même tiers.

### C4.6 — Export FEC (0.5 h)

Endpoint `GET /accounting/export/fec?fiscal_year=YEAR` qui retourne un fichier plat format FEC (normalisé par l'administration française).

### C4.7 — UI comptabilité (1 h)

Page `/(backoffice)/accounting/page.tsx` :
- Plan comptable (treeview)
- Journaux (Sales/Purchases/Bank/Cash)
- Grand livre (filtres par compte + période)
- Balance
- Lettrage
- Export FEC

## Critère d'acceptation

- ✅ Plan comptable PCG seedé
- ✅ 5+ events métier génèrent automatiquement les écritures
- ✅ Grand livre + Balance fonctionnels
- ✅ Lettrage partiel et total
- ✅ Export FEC conforme
- ✅ UI complète
- ✅ 0 régression