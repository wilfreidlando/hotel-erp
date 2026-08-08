# ADR-0025 — Frontend architecture tests (`tests/arch/`)

**Date** : 2026-07-17
**Statut** : Accepté
**Décideurs** : Équipe frontend
**Volée par** : Audit Sprint 0.5

## Contexte

Sans enforcement automatisé, les conventions architecturales
s'érodent rapidement :
- `as any` casts pour « aller plus vite ».
- `Math.random()` cassant l'idempotence offline (ADR-0003).
- Imports directs de `@hotel-erp/api-client` dans les composants
  `presentation/`, court-circuitant le pattern Hooks.

Légaliser ces patterns via CI arch tests : **chaque PR ne passe pas
si elle les réintroduit**.

## Décision

Trois règles encodées en tests Vitest dans `tests/arch/architecture.test.ts` :

1. **Aucun `as any` cast** dans `apps/app/app/**/*.tsx` ni dans
   `apps/app/src/features/**/*.{ts,tsx}`.
2. **Aucun `Math.random()`** dans ces mêmes fichiers — utiliser
   `crypto.randomUUID()` pour l'idempotence.
3. **Aucun import direct** de `@hotel-erp/api-client` dans un
   fichier `features/<domaine>/presentation/**`. Les composants
   consomment des hooks qui encapsulent l'API.

Outillage :

```json
// package.json scripts
"test":       "npm run test:arch",
"test:arch":  "vitest run --config vitest.arch.config.ts",
"test:unit":  "vitest run --config vitest.unit.config.ts",
"test:watch": "vitest"
```

CI GitHub :

```yaml
- name: Architecture tests (Vitest)
  run: npm run test:arch
```

## Conséquences

- **Une dette future** : interdit l'érosion, sans demander de
  revue manuelle.
- **Trois règles suffisent** pour V1 ; on ajoutera (eslint plugins,
  ArchiTest style) à mesure que le projet grossit.
- Le CI déjà existant `web-ci.yml` référence `pnpm` mais le repo
  utilise **npm**. Sprint 0.5 corrige : CI utilise `npm ci`
  avec `package-lock.json` (cache `npm`).
- Les `as never` de `configuration/hooks.ts` n'étaient pas
  `as any`, mais le pattern `Record<string, unknown>` non-typé
  revenait au même — Sprint 0.5 a déjà retiré ces casts (ADR-0023)
  avec une vérification post-typage (`typecheck` vert).

## À surveiller

- Ajouter une 4ᵉ règle : interdire `console.log`/`console.error`
  dans les composants production (à remplacer par `toast`).
- Étendre la couverture aux `packages/*` (interdire `as any` etc.
  dans `api-client`, `domain-types`).
