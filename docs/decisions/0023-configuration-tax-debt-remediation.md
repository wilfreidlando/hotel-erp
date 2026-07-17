# ADR-0023 — Configuration/Tax debt remediation

**Date** : 2026-07-17
**Statut** : Accepté
**Décideurs** : Équipe frontend
**Volée par** : Audit Sprint 0.5

## Contexte

`packages/domain-types/src/configuration.ts` accumulait plusieurs
incohérences silencieuses masquées par le compilateur :

1. **Type `Tax` dupliqué** : deux `export interface Tax` cohabitaient dans
   `tarification.ts` (lignes 128 et 473). La seconde n'était référencée
   par aucun consommateur (`rg "TaxKind\|Tax "` ne renvoyait que des
   déclarations) — du code mort hérité d'un brouillon de tarification.
2. **`Policy` fictif** : l'interface `{ ... rules: Record<string,
   unknown> }` ne correspond à aucun modèle Laravel. Le backend a 12
   sous-ressources distinctes (CancellationPolicy, GuaranteePolicy,
   NoShowPolicy, etc.) chacune avec des colonnes typées. Le frontend
   n'exposait que `code / name / description / priority / rules` —
   aucun de `penalty_type`, `free_cancellation_hours`, etc.
3. **`PaymentMethod` orphelin** : `PaymentMethodController.php`
   n'existe pas sur le backend (`routes/api.php` référence
   `payment-methods` mais aucun controller n'est branché). Les hooks
   frontend néanmoins `createPaymentMethod()` etc.
4. **`as never` casts** dans 8 sites de `apps/app/src/features/
   configuration/hooks.ts` — les inputs étaient typés
   `Record<string, unknown>` au lieu des `CreateXxxInput` propres.

Le `as never` était un shortcut dangereux : il rendait le compilateur
muet sans jamais corriger le fond.

## Décision

1. **Déplacer** le `Tax` utile dans
   `packages/domain-types/src/configuration.ts` (Module 6 = source de
   vérité) — aligné strictement sur `TaxResource.php`. Champs
   corrects : `name`, `code`, `type` (enum `TaxBackendType`), `rate`
   (string decimal), `min_amount`, `max_amount`, `applies_to`,
   `is_inclusive`, `status` (enum `TaxStatus`), `effective_from`,
   `effective_until`, `settings`.

2. **Supprimer** le second `Tax` (`label` / `kind`) et `TaxKind` — du
   code mort jamais consommé.

3. **Replacer** le `Policy.rules` par un `Policy.extras: Record<string,
   unknown>` placeholder. ADR documenté dans `configuration.ts`
   pour le per-type typed DTO (12 sous-ressources) à livrer dans
   le sprint 5+.

4. **Documenter** dans `configuration.ts` les drifts connus :
   - `DocumentSequence.reset_strategy` (backend) vs
     `reset_period` (ressource)
   - `DocumentSequence.document_type` (5 valeurs backend)
   - `PaymentMethod` → controller manquant

5. **Retirer** `establishment_id` des `Create*Input` : la valeur est
   résolue côté serveur depuis le header `X-Establishment-Id` (via
   `TenancyContext` ou via merge explicite dans le controller). Le
   frontend ne doit jamais l'envoyer.

6. **Supprimer** les `as never` et typer les inputs avec
   `UpsertPolicyVars` / `UpsertTaxVars` / etc. — interfaces locales
   explicites.

## Conséquences

- `typecheck` : 0 erreur (vs 8 avant)
- Le backend `TaxController.php` valide déjà la majeure partie des
  champs via `CreateTaxAction`. Tant que la nouvelle interface
  frontend envoie les mêmes noms, aucune friction runtime.
- L'écart `DocumentSequence.reset_strategy` vs `reset_period` est
  exposé via commentaire + labels UI adaptés (`yearly` ↔
  `Annuelle`).
- `Policy` reste un placeholder ; Sprint 5 introduira 12 DTOs typés.

## Sprint 0.5 — liste exhaustive des fichiers touchés

| Fichier | Changement |
|---|---|
| `packages/domain-types/src/configuration.ts` | Tax déplacé depuis tarification, 2ᵉ Tax + TaxKind supprimés, Policy schema refactoré, CreateTaxInput établissement_id retiré, CreateDocumentSequenceInput nouveau wire format, CreatePaymentMethodInput refactoré |
| `packages/domain-types/src/tarification.ts` | Tax lignes 128-148 supprimé (doublon), UpdateTaxInput ligne 451 supprimé, TaxKind ligne 449 conservé pour usages promo code |
| `apps/app/src/features/configuration/hooks.ts` | 8 `as never` retirés, `UpsertPolicyVars` / `UpsertTaxVars` / `UpsertDocumentSequenceVars` / `UpsertPaymentMethodVars` interfaces typées |
| `apps/app/app/(backoffice)/configuration/components/configuration-tabs.tsx` | PolicySheet sans priority/rules, DocumentSequenceSheet wire format, TaxSheet dropdown type/applies_to, `as Record<string, unknown>` ×4 retirés |
| `apps/app/src/features/pricing/presentation/pricing-page.tsx` | Colonnes `label` → `name`, `kind` → `type`, ajout colonne `status` |
