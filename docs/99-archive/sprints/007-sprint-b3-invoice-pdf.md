# Sprint B3 — Invoice + PDF + split-billing

> **Phase** : B (E2E workflows)
> **Effort** : 5 jours-homme
> **Dépendances** : A ✅, B1 ✅ (Folio), B2 ✅ (Pricing)
> **Status** : ⬜ Pending
> **Findings fermés** : aucun (mais corrige C1 partiellement via le PDF)

## Objectif

Compléter le module Facturation (M30) :
- `CreateInvoiceAction::resolveLines` ne retourne plus un stub vide.
- Génération PDF des factures (facture + avoir + fiche police).
- Split-billing UI (facturation par service).

À l'issue : un client peut télécharger sa facture en PDF ; une entreprise (city ledger) peut recevoir une facture splitée par service ; la fiche police est exportable.

## Tâches

### B3.1 — `CreateInvoiceAction::resolveLines` (1 h)

**Fichier** : `hotel-erp-api/app/Domain/Billing/Actions/CreateInvoiceAction.php:122-132`

Remplacer le stub `return [];` par :
```php
private function resolveLines(string $folioId): array
{
    $folio = Folio::with('charges')->findOrFail($folioId);
    return $folio->charges->map(fn (FolioCharge $charge) => [
        'description' => $charge->description,
        'quantity' => $charge->quantity,
        'unit_price_cents' => $charge->unit_price_cents,
        'total_cents' => $charge->total_cents,
        'tax_id' => $charge->tax_id,
        'folio_charge_id' => $charge->id,
    ])->all();
}
```

### B3.2 — Installer Browsershot (1 h)

**Fichier** : `hotel-erp-api/composer.json`

Ajouter :
```json
{
    "require": {
        "spatie/browsershot": "^3.57",
        "puppeteer/puppeteer": "^22.0"
    }
}
```

Note : Browsershot nécessite Chromium / Chrome sur le serveur. En Docker, ajouter dans le `Dockerfile` :
```dockerfile
RUN apt-get install -y chromium
ENV PUPPETEER_EXECUTABLE_PATH=/usr/bin/chromium
```

### B3.3 — Templates PDF (1 h)

**Fichiers à créer** :
- `hotel-erp-api/resources/views/pdf/invoice.blade.php` (facture standard)
- `hotel-erp-api/resources/views/pdf/credit-note.blade.php` (avoir)
- `hotel-erp-api/resources/views/pdf/police-form.blade.php` (fiche police / registre de police)
- `hotel-erp-api/resources/views/pdf/folio-summary.blade.php` (récap folio pour le client)

Chaque template :
- Logo hôtel (depuis `Brand`)
- En-tête (SIRET, TVA, adresse)
- Lignes (description, qty, PU, total, TVA)
- Totaux (HT, TVA, TTC)
- Pied de page (conditions de paiement, RIB)

### B3.4 — Endpoint PDF + génération (1 h)

**Fichier** : `app/Domain/Billing/Actions/GenerateInvoicePdfAction.php` (nouveau)

```php
public function execute(string $invoiceId): string
{
    $invoice = Invoice::with(['lines', 'taxes', 'payments', 'folio.charges'])->findOrFail($invoiceId);
    $pdf = Browsershot::html(view('pdf.invoice', ['invoice' => $invoice])->render())
        ->format('A4')
        ->save(storage_path('app/pdfs/' . $invoice->id . '.pdf'));
    return $pdf;
}
```

**Endpoint** : `GET /billing/invoices/{id}/pdf` (déjà dans api-client, pas dans backend).

Ajouter aussi :
- `GET /billing/invoices/{id}/police-form` (fiche police française, exigée par la loi)
- `GET /billing/folio/{id}/summary`

### B3.5 — Split-billing backend (0.5 h)

**Fichier** : `app/Domain/Billing/Actions/SplitFolioByServiceAction.php` (nouveau)

Permet de générer N factures à partir d'un folio, groupées par service (chambre, room service, minibar, spa, etc.).

**Endpoint** : `POST /billing/folios/{id}/split-invoices` body `{ grouping: 'service' | 'date' | 'guest' }`.

### B3.6 — Frontend : UI Invoice + Split (0.5 h)

Mettre à jour `apps/app/src/features/billing/presentation/billing-page.tsx` :
- Ajouter bouton "Télécharger PDF" sur chaque ligne facture.
- Ajouter onglet "Split-billing" avec preview avant génération.

### B3.7 — Tests (1 h)

- `tests/Feature/Billing/InvoiceGenerationTest.php` — création facture, vérif montants.
- `tests/Feature/Billing/InvoicePdfTest.php` — génération PDF, vérif taille > 0.
- `tests/Feature/Billing/SplitFolioTest.php` — split par service, vérif N factures.

## Quality gates

```bash
cd hotel-erp-api
docker compose -f ../docker-compose.api.yml up -d
docker exec hotel-erp-api php artisan migrate:fresh --seed
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
php artisan test --parallel --coverage --min=80

# Test PDF manuel
curl -o /tmp/test.pdf http://localhost:8000/api/v1/billing/invoices/<id>/pdf -H "Authorization: Bearer ..."
file /tmp/test.pdf  # doit afficher "PDF document"
```

## Commits

```
fix(billing): CreateInvoiceAction::resolveLines pulls lines from folio

Refs: docs/sprints/007-sprint-b3-invoice-pdf.md
```

```
feat(billing): install spatie/browsershot for PDF generation

Refs: docs/sprints/007-sprint-b3-invoice-pdf.md
```

```
feat(billing): add invoice + credit-note + police-form PDF templates

Refs: docs/sprints/007-sprint-b3-invoice-pdf.md
```

```
feat(billing): add /billing/invoices/{id}/pdf endpoint

Refs: docs/sprints/007-sprint-b3-invoice-pdf.md
```

```
feat(billing): add split-folio-by-service action and endpoint

Refs: docs/sprints/007-sprint-b3-invoice-pdf.md
```

```
feat(frontend): add PDF download and split-billing UI on billing page

Refs: docs/sprints/007-sprint-b3-invoice-pdf.md
```

```
test(billing): add tests for invoice generation, PDF, and split-billing

Refs: docs/sprints/007-sprint-b3-invoice-pdf.md
```

## Critère d'acceptation

- ✅ `CreateInvoiceAction::resolveLines` retourne les vraies lignes du folio
- ✅ Browsershot installé, Chromium dans Docker
- ✅ 4 templates PDF (invoice, credit-note, police-form, folio-summary)
- ✅ Endpoints PDF fonctionnels
- ✅ Split-billing par service/date/guest
- ✅ UI mise à jour avec download PDF
- ✅ Tests Pest pour invoice/PDF/split
- ✅ 0 régression