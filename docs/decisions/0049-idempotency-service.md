# ADR-0049 — Service d'idempotence réutilisable

> **Statut** : Acté · **Date** : 18 août 2026
> **Décideurs** : ingénierie (décision technique, aucun arbitrage métier requis)
> **Fonde** : [ADR-0021](0021-offline-idempotence.md), [D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé)
> **Périmètre** : `hotel-erp-api/app/Domain/Support/Idempotency/*`, `hotel-erp-api/database/migrations/2026_07_30_000004_create_idempotency_keys_table.php`, `Payment` (modèle + migration), `SettlePosSaleAction`/`SettlePosSaleInput`, `ThreeWayMatchAction`

---

## 1. Contexte

ADR-0021 spécifie déjà la sémantique attendue de l'idempotence offline (clé unique par établissement, comparaison de la charge utile, rejeu de la réponse mémorisée). La table `idempotency_keys` existe (`create_idempotency_keys_table.php` : `id, key unique, result_id, expires_at`) mais n'a **jamais été généralisée** :

| Constat | Détail |
|---|---|
| Un seul consommateur réel | `app/Domain/Purchasing/Actions/ThreeWayMatchAction.php:36-128`, requêtes `DB::table('idempotency_keys')` brutes, clé manuellement namespacée (`"3wm:{$invoiceId}:{$idempotencyKey}"`) |
| Idempotence financière **simulée**, pas garantie | `Payment` n'a aucune colonne `idempotency_key`. `RecordPaymentAction.php:35-41` déduplique via `Payment::where('provider_reference', $input->idempotency_key)` — `provider_reference` n'a **aucune contrainte unique** en base (`create_billing_tables.php:155`). Une course concurrente peut créer deux paiements pour la même intention |
| Champ mort côté POS | `SettlePosSaleInput.php:19,44` accepte un `idempotency_key`, mais `SettlePosSaleAction.php:97-121` ne le transmet jamais à `CreatePaymentInput` — silencieusement perdu |
| Aucune colonne sur les domaines à câbler | Folio (partiel, voir §2), Room Service, Caisse : aucune trace d'idempotence |

Le chantier 5 (circuit de remontée hors-ligne) doit câbler l'idempotence sur 5 nouveaux domaines (Folio, POS, Caisse, Maintenance-création, Réservations-création). Répéter le patron ad hoc de `ThreeWayMatchAction` cinq fois serait la dette technique explicitement proscrite par le porteur produit.

---

## 2. Décision

### 2.1 Service unique, consommé par `BaseAction`

`App\Domain\Support\Idempotency\IdempotencyService` :

```php
public function execute(string $establishmentId, string $key, string $requestHash, Closure $operation): mixed
```

- Vérifie `(establishment_id, idempotency_key)` dans `idempotency_keys`.
- Si trouvé et `request_hash` identique → retourne la réponse mémorisée (`result_id` déréférencé), **sans ré-exécuter** `$operation`.
- Si trouvé et `request_hash` différent → lève `IdempotencyConflictException` (409, `reason_code: IDEMPOTENCY_CONFLICT`) — la règle absolue du dépôt : jamais d'écrasement sur une opération déjà comptabilisée.
- Sinon → exécute `$operation` dans la transaction de l'Action appelante, mémorise le résultat, retourne.

`BaseAction` gagne une méthode protégée `idempotent(string $key, Closure $operation)` qui résout `establishment_id` depuis le contexte de tenance déjà disponible et calcule `request_hash` à partir de l'Input sérialisé. Toute Action offline-writable (Folio, POS, Caisse, Maintenance-création, Room Service, Réservations-création) l'appelle en **première étape**, avant toute règle métier — l'idempotence protège contre le doublon, elle ne remplace pas la validation.

Nouveau modèle `App\Domain\Support\Idempotency\IdempotencyKey` (Eloquent, table existante) — remplace les accès `DB::table()` bruts.

### 2.2 Colonne réelle sur `payments`

Nouvelle migration : `idempotency_key UUID NULL` + index unique `(establishment_id, idempotency_key)` sur `payments`. `RecordPaymentAction.php` cesse de dédupliquer via `provider_reference`, qui redevient une référence externe purement descriptive (numéro de transaction Mobile Money, référence de terminal de paiement) — jamais une clé d'idempotence.

### 2.3 Câblage du champ mort POS

`SettlePosSaleAction.php:97-121` transmet désormais `SettlePosSaleInput::$idempotency_key` jusqu'à `CreatePaymentInput`. Un settlement rejoué avec la même clé ne crée jamais un second paiement.

### 2.4 Sort de `ThreeWayMatchAction`

Migre vers `IdempotencyService` — son usage (garantir qu'un rapprochement facture/bon de commande/réception ne s'applique qu'une fois) est structurellement identique au cas général. Aucune justification trouvée pour un mécanisme distinct ; pas d'exception documentée.

### 2.5 Côté client — une seule fonction de génération

`packages/offline/src/idempotency.ts::mintIdempotencyKey()` reste la **seule** source de clé côté terminal (UUIDv7, cohérent avec ADR-0003). Chaque repository PowerSync l'appelle au moment de l'`INSERT INTO pending_mutations` — jamais recalculée ailleurs, jamais régénérée au moment de l'envoi (la valeur stockée doit être celle réellement transmise, sinon un retry après coupure changerait de clé et casserait la garantie).

---

## 3. Ce que cette décision NE fait PAS

- Ne construit pas les endpoints de remontée eux-mêmes (ADR-0050).
- Ne modifie pas le comportement de `Folio.idempotency_key`/`folio_charges` (déjà correct depuis `2026_08_01_000021_add_idempotency_key_to_folios.php`) — Folio consomme le service, ne change pas de schéma sur ce point.
- Ne traite pas Room Service au-delà de la préparation du service générique — le domaine lui-même est hors périmètre du chantier 5 (D-066).

---

## 4. Conséquences

### Positives
- Une seule implémentation d'idempotence dans tout le dépôt, testée une fois, réutilisée partout.
- Élimine un risque réel de double paiement (contrainte unique DB, pas seulement applicative).
- Le champ mort POS devient fonctionnel sans changement d'API visible côté client (le champ existait déjà dans le contrat).

### Négatives / dette assumée
- Migration de `ThreeWayMatchAction` : risque de régression sur un mécanisme de rapprochement financier déjà en production — à couvrir par un test de non-régression avant bascule.
- La colonne `idempotency_key` sur `payments` est ajoutée `NULL`-able pour ne pas casser les paiements historiques déjà en base ; elle devient obligatoire uniquement pour les nouveaux flux offline.
