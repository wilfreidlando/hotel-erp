# ADR-0018 — ESLint flat config + Prettier + husky + lint-staged governance

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead, Lead dev frontend
- **Supersède** : aucune (premier ADR sur la gouvernance frontend)

## Contexte

Le frontend Next.js (`apps/app/`) n'avait jusqu'à Sprint A1 :

- **Aucun fichier `.eslintrc*`** — `package.json:21` mentionnait lui-même "ESLint config not configured yet — see docs/decisions/0018-*".
- **Aucun fichier `.prettierrc*`**.
- **Aucun pre-commit hook** (pas de husky, pas de lint-staged).
- **Aucune commande `pnpm lint`** fonctionnelle — le script dans `package.json` était absent.
- **`as any` interdit** par le test d'architecture mais pas enforce par ESLint.
- **`as unknown as`** toléré (le test d'arch ne le couvrait pas avant Sprint A1).

Conséquence : n'importe quelle dette TS pouvait être committée sans signal. Les conventions (strict, no-explicit-any, accessibility, import ordering) n'étaient que documentées, pas enforced.

AGENTS.md annonce `pnpm lint` (ESLint + Prettier) mais ce n'était pas implémenté.

## Décision

On installe la stack de gouvernance standard :

| Outil | Version | Rôle |
|---|---|---|
| ESLint | ^9.10 | Flat config (compatible Next.js 15 App Router) |
| typescript-eslint | ^8.0 | Règles TS strict (recommended-type-checked + stylistic-type-checked) |
| eslint-plugin-react | ^7.36 | Conventions React 19 |
| eslint-plugin-react-hooks | ^5.0 | Règles des hooks |
| eslint-plugin-jsx-a11y | ^6.10 | Accessibilité (WCAG) |
| eslint-plugin-import | ^2.31 | Ordre et dédup des imports |
| @next/eslint-plugin-next | latest | Conventions Next.js |
| Prettier | ^3.3 | Formatage |
| prettier-plugin-tailwindcss | ^0.6 | Ordre des classes Tailwind |
| husky | ^9.1 | Git hooks |
| lint-staged | ^15.2 | Outils sur fichiers stagés uniquement |

### Configuration

- **`apps/app/eslint.config.mjs`** : flat config TypeScript strict + a11y + import ordering. `recommended-type-checked` pour la sécurité maximale.
- **`apps/app/.prettierrc.json`** : `printWidth: 100`, `singleQuote: false`, `trailingComma: "all"`, Tailwind plugin.
- **`apps/app/.lintstagedrc.json`** : ESLint --fix + Prettier sur `*.{ts,tsx}`, Prettier seul sur `*.{json,md,css,yml}`.
- **`apps/app/.husky/pre-commit`** : `pnpm exec lint-staged`.

### Scripts npm

```json
{
  "lint": "eslint . --max-warnings=0",
  "lint:fix": "eslint . --fix",
  "format": "prettier --write \"**/*.{ts,tsx,json,md,css}\"",
  "format:check": "prettier --check \"**/*.{ts,tsx,json,md,css}\"",
  "prepare": "husky"
}
```

### Intégration CI

Le pipeline `web-ci.yml` exécute `pnpm lint` et `pnpm format:check` après le typecheck.

## Conséquences

### Positives

- ✅ Convention enforced : impossible de merger une PR avec une dette TS ou un problème d'accessibilité.
- ✅ Pre-commit hook bloque localement, avant même le push (gain de temps sur la review).
- ✅ Cohérence du formatage automatique (plus de débat tab vs space, etc.).
- ✅ Tailwind classes ordonnées automatiquement (perf CSS marginal + lisibilité).

### Négatives (assumées)

- ⚠️ Le `recommended-type-checked` peut lever ~50 warnings sur le code existant. Sprint A1 introduit le tool ; Sprint A4 (Base de tests) traite le backlog.
- ⚠️ Husky nécessite un rebase (`husky install`) sur les worktrees. Documenté dans AGENT-HANDOVER.md.
- ⚠️ Prettier peut re-formater massivement les fichiers au premier `pnpm format`. À faire en commit séparé.

## Alternatives considérées

- **Biome** (rejetée pour V1) : plus rapide mais moins mature que ESLint + Prettier pour Next.js 15. Réévaluation Phase 2+.
- **Dprint** (rejetée) : excellent mais adoption faible, ecosystem limitée.
- **Continue sans lint** (rejetée) : viole AGENTS.md §"Engineering principles".

## Liens

- `apps/app/eslint.config.mjs`
- `apps/app/.prettierrc.json`
- `apps/app/.lintstagedrc.json`
- `apps/app/.husky/pre-commit`
- `tests/arch/architecture.test.ts` (étendu en Sprint A1.5 pour interdire `as unknown as` et `as never`)