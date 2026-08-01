# Sprint HF1ter — Configuration Critical Fixes

> **Statut** : Planifié  
> **Date** : 01/08/2026  
> **Durée estimée** : 2.5 jours (~17.5h)  
> **Branche** : `hotfix/sprint-hf1ter-configuration`  
> **Trigger** : Audit statique du module Configuration (01/08/2026) + relecture DCD Volume 2 (Module 6, 14, 11, 38) confirmant que **17 sous-domaines Configuration sont orphelins** et que **2 bugs bloquent le runtime** (DocumentSequence dupliqué).

---

## Pourquoi CE sprint en premier

L'audit statique révèle que **2 bugs Configuration bloquent le runtime** :

1. **Double `DocumentSequence`** (Support\Sequences\DocumentSequence legacy + Configuration\Models\DocumentSequence) — 7 actions métier (OpenPosSale, CreatePurchaseOrder, CreateInventoryCount, CreateStockTransfer, etc.) **crashent au runtime** car la migration ne crée que les colonnes du nouveau schéma.

2. **`CreateInvoiceAction` hardcoded `currency=EUR` et `tax_code=TVA`** — toutes les factures sortent en EUR peu importe la config, et la taxe s'appelle "TVA" peu importe le type configuré.

Le DCD Volume 2 précise (Module 6, Module 14) :
- L'établissement ne peut être activé que si **devise + taxes** sont configurées (Parcours 1, l. 65)
- Les politiques de **garantie, pénalité d'annulation, no-show** (Module 6) sont lues au check-in/out (Module 14, l. 779, l. 1873)
- La **charte graphique** (Module 6) personnalise le booking engine (Module 11, l. 2031)
- Les **workflows** (Module 6) sont consommés par les achats (l. 1999) et le marketing automation (Module 38, l. 1689)

→ **HF1ter débloque en cascade** : sans unification DocumentSequence, aucun ticket POS / BC / inventaire ne peut être créé. Sans correction des hardcodings currency/tax, toutes les factures sont fausses. Sans intégration des politiques, le check-in/out Module 14 reste non-conforme au cahier des charges.

**Ordre d'exécution** : HF1ter → HF1 → HF1bis → M2.

---

## Critères d'acceptation globaux

- `OpenPosSaleAction`, `CreatePurchaseOrderAction`, `CreateInventoryCountAction`, `CreateStockTransferAction`, `CreateGoodsReceiptAction`, `CreatePurchaseRequestAction`, `ConvertPurchaseRequestToPoAction` exécutent sans `column does not exist`
- `CreateInvoiceAction` lit la devise depuis `Establishment.currency` ou `Currency.is_base`
- `CreateInvoiceAction` lit le `tax_code` depuis le modèle `Tax` réel
- `QuoteReservationAction` ne cumule pas une taxe `tourist_tax` sur le subtotal quand `applies_to='room_rate'`
- `PolicyController` utilise des slugs de permissions cohérents par type de politique
- `UpdateWorkflowAction` émet `WorkflowUpdated` au lieu de `WorkflowCreated`
- `WorkflowDefinition.code` est unique par `(establishment_id, code)`
- `SmsTemplate` est créable/modifiable via API
- Tous les controllers Configuration utilisent des `FormRequest`
- Un seeder installe des configurations par défaut pour tout nouvel établissement
- `ConfigurationChanged` invalide le cache Redis

---

## Tickets (13 tickets, ordonnés par criticité runtime)

### CONF-T1 — 🚨 Unifier les 2 `DocumentSequence` (BLOQUANT RUNTIME)

**Bug actuel** :
- `App\Support\Sequences\DocumentSequence` (legacy, 93 l.) — utilise colonnes `type`, `date_key`, `current_value` qui **n'existent pas en DB**
- `App\Domain\Configuration\Models\DocumentSequence` (moderne) — utilise colonnes `document_type`, `prefix`, `padding`, `last_value`, `last_year` qui **existent** dans la migration

**Actions qui crashent en runtime** (7 actions) :
- `CreatePurchaseOrderAction.php:28`
- `OpenPosSaleAction.php:45`
- `CreateInventoryCountAction.php:25`
- `CreateStockTransferAction.php:64`
- `CreateGoodsReceiptAction.php:54`
- `CreatePurchaseRequestAction.php:26`
- `ConvertPurchaseRequestToPoAction.php:40`

**Décision** : conserver `Configuration\Models\DocumentSequence` (schéma riche, RLS OK, lock correct, tests présents). Migrer les 7 actions vers `NextDocumentNumberAction`.

**Fichiers à modifier** :
- `app/Domain/Inventory/Actions/CreateInventoryCountAction.php`
- `app/Domain/Inventory/Actions/CreateStockTransferAction.php`
- `app/Domain/Purchasing/Actions/CreatePurchaseRequestAction.php`
- `app/Domain/Purchasing/Actions/CreatePurchaseOrderAction.php`
- `app/Domain/Purchasing/Actions/CreateGoodsReceiptAction.php`
- `app/Domain/Purchasing/Actions/ConvertPurchaseRequestToPoAction.php`
- `app/Domain/Pos/Actions/OpenPosSaleAction.php`

**Nouveau type `document_type`** à ajouter dans `NextDocumentNumberAction::getDefaultPrefix()` :
```php
'purchase_request' => 'PR',
'purchase_order' => 'PO',
'goods_receipt' => 'GR',
'inventory_count' => 'IC',
'stock_transfer' => 'ST',
'pos_sale' => 'POS',
```

**Acceptance** : les 7 actions s'exécutent et créent une entrée `document_sequences` avec `document_type` adapté.

**Estimation** : 3h.

---

### CONF-T2 — Corriger `UpdateWorkflowAction` (émet `WorkflowCreated` au lieu de `WorkflowUpdated`)

**Fichier** : `app/Domain/Configuration/Actions/UpdateWorkflowAction.php:28`

**Bug** : émet `WorkflowCreated` à chaque update, ce qui déclenche les listeners de création au lieu de modification.

**Correctif** :
1. Créer `app/Domain/Configuration/Events/WorkflowUpdated.php` (clone de WorkflowCreated avec nom différent)
2. Modifier `UpdateWorkflowAction` pour émettre `WorkflowUpdated`

**Acceptance** : un `PATCH /configuration/workflows/{id}` émet `WorkflowUpdated`, pas `WorkflowCreated`.

**Estimation** : 30min.

---

### CONF-T3 — Corriger le mapping `PolicyController::authorize()`

**Fichier** : `app/Http/Controllers/Api/V1/Configuration/PolicyController.php:354`

**Bug actuel** :
```php
$policies.write` → `'configuration.tax.manage'
// ❌ slug tax.manage utilisé pour écrire N'IMPORTE QUELLE politique
```

**Correctif** : générer dynamiquement le slug par type :
```php
$permission = "configuration.policy.{$type}.write";
```
(ou étendre `ConfigurationPolicy` avec une méthode `write($type)`)

**Acceptance** : un manager autorisé à `cancellation.write` ne peut pas écrire sur `pets`.

**Estimation** : 1h.

---

### CONF-T4 — Supprimer le hardcoded `'currency' => 'EUR'` dans `CreateInvoiceAction`

**Fichier** : `app/Domain/Billing/Actions/CreateInvoiceAction.php:68`

**Bug** : `'currency' => 'EUR'` codé en dur.

**Correctif** :
```php
// Avant
'currency' => 'EUR',
// Après
'currency' => $this->resolveCurrency($input),  // helper privé
```

Le helper :
1. Lit `$input->currency` s'il est fourni (et existe dans `Currency`)
2. Sinon, lit `Currency::where('is_base', true)->where('establishment_id', ...)->value('code')`
3. Sinon fallback `EUR` + log warning

**Acceptance** : un établissement avec `is_base = USD` produit une facture en USD.

**Estimation** : 1h.

---

### CONF-T5 — Supprimer le hardcoded `tax_code => 'TVA'` dans `CreateInvoiceAction`

**Fichier** : `app/Domain/Billing/Actions/CreateInvoiceAction.php:119`

**Bug** : `'tax_code' => 'TVA'` codé en dur au lieu de lire le `code` du modèle `Tax`.

**Correctif** : passer le `Tax` au moment du regroupement :
```php
foreach ($groupedTaxes as $taxId => $amount) {
    $tax = Tax::find($taxId);
    $invoice->taxes()->create([
        'code' => $tax->code,        // ✅ lu depuis le modèle
        'label' => $tax->name,       // ✅ label dynamique
        'rate' => $tax->rate,
        'base_cents' => $baseAmount,
        'amount_cents' => $taxAmount,
        'is_inclusive' => $tax->is_inclusive,
    ]);
}
```

**Acceptance** : un Tax avec `code='TOURIST_TAX_PARIS'` produit une ligne `taxes` avec `code='TOURIST_TAX_PARIS'`.

**Estimation** : 30min.

---

### CONF-T6 — Filtrer `QuoteReservationAction` par `applies_to` (correction double-comptage)

**Fichier** : `app/Domain/Reservation/Actions/QuoteReservationAction.php:73-97`

**Bug** : applique **TOUTES** les taxes actives sur le subtotal → la taxe `tourist_tax` (`applies_to=room_rate`) est comptée deux fois (une fois sur les nuits, une fois sur le subtotal incluant les extras).

**Correctif** : grouper les taxes par `applies_to` et appliquer chacune sur sa base :
```php
$taxGroups = $taxes->groupBy('applies_to');
foreach ($taxGroups as $appliesTo => $group) {
    $base = match($appliesTo) {
        'room_rate' => $nightsSubtotal,
        'food' => $foodSubtotal,
        'beverage' => $beverageSubtotal,
        'extra' => $extrasSubtotal,
        default => $totalSubtotal,
    };
    foreach ($group as $tax) {
        $taxAmount = (int) round($base * (float) $tax->rate);
        $result['taxes'][] = [...];
        $result['tax_total'] += $taxAmount;
    }
}
```

**Acceptance** : test unitaire `QuoteReservationActionTest` couvre 4 cas : VAT seule, VAT+tourist_tax, food tax sur extras uniquement.

**Estimation** : 2h.

---

### CONF-T7 — `WorkflowDefinition.code` UNIQUE par `(establishment_id, code)`

**Fichier** : `database/migrations/2026_07_12_000014_create_workflow_definitions_table.php:18`

**Bug** : `$table->string('code')->unique()` global au lieu de composite.

**Correctif** :
- Nouvelle migration `2026_08_01_000010_make_workflow_code_unique_per_establishment.php` :
  - `dropUnique('workflow_definitions_code_unique')` (ou nom réel)
  - `$table->unique(['establishment_id', 'code'])`

**Acceptance** : 2 établissements peuvent avoir chacun un workflow avec `code='WF_REFUND'`.

**Estimation** : 30min.

---

### CONF-T8 — Ajouter POST/PATCH sur `SmsTemplateController`

**Fichier** : `app/Http/Controllers/Api/V1/Configuration/SmsTemplateController.php`

**Bug** : routes `POST`/`PATCH` absentes (`routes/api.php:187-189`).

**Correctif** :
1. Créer `app/Domain/Configuration/Actions/CreateSmsTemplateAction.php`
2. Créer `app/Domain/Configuration/Actions/UpdateSmsTemplateAction.php`
3. Créer leurs Input DTOs
4. Ajouter les routes manquantes
5. Ajouter `store()` et `update()` au controller

**Acceptance** : `POST /api/v1/configuration/sms-templates` crée un template.

**Estimation** : 1h.

---

### CONF-T9 — Nettoyer `use Illuminate\Validation\Rule;` inutile

**Fichier** : `app/Http/Controllers/Api/V1/Configuration/PolicyController.php:23`

**Correctif** : retirer la ligne.

**Acceptance** : PHPStan level 8 ne signale plus l'unused import.

**Estimation** : 5min.

---

### CONF-T10 — FormRequests pour tous les controllers Configuration

**Fichiers à créer** :
- `app/Http/Requests/Api/V1/Configuration/CreateTaxRequest.php`
- `app/Http/Requests/Api/V1/Configuration/UpdateTaxRequest.php`
- `app/Http/Requests/Api/V1/Configuration/CreateCurrencyRequest.php`
- `app/Http/Requests/Api/V1/Configuration/UpdateCurrencyRequest.php`
- `app/Http/Requests/Api/V1/Configuration/CreateDocumentTemplateRequest.php`
- `app/Http/Requests/Api/V1/Configuration/UpdateDocumentTemplateRequest.php`
- `app/Http/Requests/Api/V1/Configuration/CreateEmailTemplateRequest.php`
- `app/Http/Requests/Api/V1/Configuration/UpdateEmailTemplateRequest.php`
- `app/Http/Requests/Api/V1/Configuration/CreateSmsTemplateRequest.php` (cf. T8)
- `app/Http/Requests/Api/V1/Configuration/UpdateSmsTemplateRequest.php`
- `app/Http/Requests/Api/V1/Configuration/CreateWorkflowRequest.php`
- `app/Http/Requests/Api/V1/Configuration/UpdateWorkflowRequest.php`
- `app/Http/Requests/Api/V1/Configuration/CreateRoleThresholdRequest.php`
- `app/Http/Requests/Api/V1/Configuration/UpdateRoleThresholdRequest.php`

**Controllers à modifier** :
- `TaxController`, `CurrencyController`, `DocumentTemplateController`, `EmailTemplateController`, `SmsTemplateController`, `WorkflowController`, `RoleThresholdController`

**Acceptance** : tous les controllers injectent FormRequest, plus jamais `Request` standard.

**Estimation** : 3h.

---

### CONF-T11 — Seeder de configuration par défaut

**Fichier à créer** : `app/Domain/Configuration/Seeders/DefaultConfigurationSeeder.php`

**À seeder par établissement** :
- 1 Currency `EUR` (`is_base=true`, `exchange_rate_to_base=1`)
- 1 Currency `USD` (`is_base=false`, `exchange_rate_to_base=1.085`)
- 1 Tax `VAT 20%` (`type=vat`, `rate=0.2000`, `applies_to='total'`)
- 1 Tax `Tourist Tax Paris` (`type=tourist_tax`, `rate=0.08`, `applies_to='room_rate'`)
- 1 CancellationPolicy (`free_cancellation_hours=48`, `penalty_type='percent'`, `penalty_value=50`)
- 1 NoShowPolicy (`qualification_delay_hours=2`, `penalty_type='first_night'`)
- 1 EarlyLatePolicy (`standard_checkin_time='15:00'`, `standard_checkout_time='11:00'`, `early_checkin_grace_hours=3`, `late_checkout_grace_hours=2`)
- 1 RatePeriod (`name='Haute saison'`, `season='high'`, `adjustment_percent=20`)
- 1 SupportedLanguage (`code='fr'`, `is_default=true`)
- 1 SupportedLanguage (`code='en'`, `is_default=false`)
- 1 PaymentMethod (`code='cash'`, `is_default=true`)
- 1 PaymentMethod (`code='card'`, `is_default=false`)

**Hook** : déclenché à `EstablishmentCreated` event (listener).

**Acceptance** : un nouvel établissement créé déclenche automatiquement le seeder et a ses configs par défaut opérationnelles.

**Estimation** : 2h.

---

### CONF-T12 — Factories pour les 9 modèles de politiques

**Fichiers à créer** :
- `database/factories/CancellationPolicyFactory.php`
- `database/factories/GuaranteePolicyFactory.php`
- `database/factories/NoShowPolicyFactory.php`
- `database/factories/ModificationPolicyFactory.php`
- `database/factories/ChildrenPolicyFactory.php`
- `database/factories/PetsPolicyFactory.php`
- `database/factories/AgePolicyFactory.php`
- `database/factories/EarlyLatePolicyFactory.php`
- `database/factories/DamageDepositPolicyFactory.php`
- `database/factories/PublicHolidayFactory.php`
- `database/factories/PaymentMethodFactory.php`
- `database/factories/SupportedLanguageFactory.php`

**Acceptance** : `CancellationPolicy::factory()->create()` fonctionne dans les tests.

**Estimation** : 1h.

---

### CONF-T13 — Listener d'invalidation cache sur `ConfigurationChanged` + cache Redis

**Fichiers** :
- Nouveau : `app/Listeners/Configuration/InvalidateConfigurationCacheListener.php`
- Modifier : `app/Providers/DomainServiceProvider.php` (enregistrer le listener)

**Logique** :
```php
final class InvalidateConfigurationCacheListener
{
    public function handle(ConfigurationChanged $event): void
    {
        Cache::tags("config:{$event->entityType}:{$event->establishmentId}")->flush();
    }
}
```

**Pré-requis** : ajouter `Cache::tags(['config:tax:'.$id])->remember(...)` dans `TaxResolver::resolveFor()` et autres lecteurs.

**Acceptance** : un `PATCH /configuration/taxes/{id}` invalide immédiatement le cache de résolution des taxes.

**Estimation** : 2h.

---

## Effort total

| Ticket | Estimation | Type |
|---|---|---|
| CONF-T1 — Unifier DocumentSequence | 3h | 🚨 Runtime blocker |
| CONF-T2 — WorkflowUpdated event | 0.5h | Bug |
| CONF-T3 — PolicyController slugs | 1h | Sécurité |
| CONF-T4 — Currency hardcoded | 1h | Bug |
| CONF-T5 — Tax hardcoded | 0.5h | Bug |
| CONF-T6 — applies_to filter | 2h | Bug métier |
| CONF-T7 — Workflow unique composite | 0.5h | Bug multi-tenant |
| CONF-T8 — SmsTemplate POST/PATCH | 1h | Fonctionnalité |
| CONF-T9 — Nettoyage import | 0.05h | Cosmétique |
| CONF-T10 — FormRequests | 3h | Convention |
| CONF-T11 — Seeder default | 2h | Fonctionnalité |
| CONF-T12 — Factories politiques | 1h | Tests |
| CONF-T13 — Cache listener | 2h | Performance |
| **Total** | **~17.5h (≈ 2.5 jours)** | |

---

## Livrables

- 1 commit par ticket (13 commits) sur branche `hotfix/sprint-hf1ter-configuration`
- 1 nouvelle migration : `2026_08_01_000010_make_workflow_code_unique_per_establishment.php`
- 1 nouvel event : `WorkflowUpdated`
- 1 nouvelle action : `CreateSmsTemplateAction`, `UpdateSmsTemplateAction`
- 14 nouveaux FormRequests
- 12 nouvelles Factories
- 1 nouveau seeder : `DefaultConfigurationSeeder`
- 1 nouveau listener : `InvalidateConfigurationCacheListener`

---

## Tests de non-régression

```bash
php -l <fichier_modifié>
vendor/bin/pest tests/Feature/Api/V1/Configuration/
vendor/bin/pest tests/Feature/Api/V1/Pos/PosContractTest.php
vendor/bin/pest tests/Feature/Api/V1/Purchasing/
vendor/bin/pest tests/Unit/Domain/Configuration/
vendor/bin/pest tests/Unit/Domain/Reservation/QuoteReservationActionTest.php
vendor/bin/pest tests/Architecture/ArchitectureTest.php
```

---

## Dépendances inter-sprints

```
HF1ter ──bloque──> HF1 (events Inventory/POS/Billing)
                ──bloque──> HF1bis (check-in/out DB::transaction)
                ──bloque──> Sprint M2 (intégration politiques dans check-in/out, facturation, no-show)

HF1 ──bloque──> HF1bis
HF1bis ──bloque──> M2
```

---

## Risques résiduels après HF1ter

- Les **politiques** (Cancellation, NoShow, etc.) sont toujours **stockées mais pas consommées** par les actions (intégration = Sprint M2)
- **Aucun listener** sur `TaxCreated`/`TaxUpdated` (sauf `ConfigurationChanged` via cache)
- **Workflows sans moteur d'exécution** (EvaluateWorkflowAction retourne un step mais ne crée pas d'instance persistante)
- **Aucun EmailTemplate/SmsTemplate/DocumentTemplate consommé** par les listeners (intégration = Sprint M2)
- **RatePeriod/PublicHoliday/RoleThreshold** toujours non consommés
- **Multi-currency** stocké mais pas de moteur de conversion (intégration = Sprint M2)
- Pas de **fallback i18n** sur les templates

---

## Conformité DCD

| Exigence DCD (Module 6) | Couverte par HF1ter ? |
|---|---|
| Éditeur de workflow (l. 287) | Partiel (CRUD OK, exécution = M2) |
| Taxes & devises configurables (l. 289) | Partiel (CRUD OK, intégration = M2) |
| Plages tarifaires (l. 291) | Non (modèle OK, pas de seeder auto) |
| Charte graphique (l. 293) | Non (Module Branding non démarré) |
| Éditeur modèles documents (l. 295) | Partiel (CRUD OK, pas consommé) |
| Éditeur modèles email/SMS (l. 297) | Partiel (CRUD OK, pas consommé) |
| Gestion rôles & seuils (l. 299) | Partiel (CRUD OK, pas de consommateur) |
| Workflow de validation d'achat (l. 305-311) | Non (moteur = M2) |
| Personnalisation facture (l. 313-325) | Non (Sprint M2) |
| Plages tarifaires effectives (l. 327-335) | Non (Sprint M2) |
| **Validation obligatoire avant activation** (l. 65) | Partiel (seeder default = HF1ter, validation policy = M2) |
