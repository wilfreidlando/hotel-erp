# `docs/99-archive/` — Documentation obsolète, conservée pour audit

## Statut : ne rien lire d'ici comme une instruction

Tous les documents de ce dossier sont **hors service**. Ils décrivent un état du projet, un plan d'exécution ou une gouvernance qui ne sont plus en vigueur. Plusieurs contiennent des affirmations **factuellement fausses** aujourd'hui.

> **Aucun développement ne doit être cadré à partir d'un fichier de ce dossier.**
> La référence est [`docs/`](../) (hors `99-archive/`) et [`specs/`](../../specs/).

Ils sont conservés — et non supprimés — pour trois raisons : comprendre pourquoi certaines parties du code ont la forme qu'elles ont, retrouver la trace d'une décision passée, et auditer l'écart entre ce qui était planifié et ce qui a été livré.

## Contenu archivé le 8 août 2026

| Élément | Raison de l'archivage |
|---|---|
| `PLAN.md` | Plan d'exécution en 18 sprints daté du 30/07/2026. Son état des lieux est partiellement faux (voir tableau ci-dessous). Relève de la mission développement, pas de la documentation de référence. |
| `HOTFIX-CHECKLIST.md` | Liste de 10 findings critiques datée. Plusieurs sont résolus, la liste n'a pas été tenue à jour. |
| `AGENT-HANDOVER.md` | Guide d'onboarding renvoyant vers `PLAN.md` et les sprints, tous deux archivés. |
| `sprints/` (28 fichiers) | Journal d'exécution sprint par sprint. Aucune valeur de cadrage pour l'avenir. |
| `modules/` (8 fiches + `integration-matrix.md`) | Fiches **techniques** (tables, endpoints, critères d'acceptation de sprint), pas des fiches métier. Remplacées par `docs/01-metier/modules/`. L'en-tête de `integration-matrix.md` pointe vers un fichier de spec qui n'existe pas. |
| `decisions/0013, 0015, 0023, 0024, 0025, 0030` | Numérotés comme des ADR mais ce sont des rapports d'audit ou des plans d'exécution, pas des décisions d'architecture. |
| `architecture/0008-frontend-refactor.md`, `architecture/powersync-mongodb-dev.md` | Notes d'implémentation datées, redondantes avec les ADR 0014 et 0017. |

Supprimé (et non archivé) : `docs/operations/next-session-prompt.md` — prompt jetable d'une session de travail passée, sans valeur documentaire.

## Affirmations fausses relevées dans les documents archivés

Vérifiées sur disque le 8 août 2026. Elles illustrent pourquoi ces documents ne peuvent plus servir de cadrage.

| Affirmation | Où | Réalité constatée |
|---|---|---|
| « ESLint / Prettier non configurés » | `PLAN.md` §3.2 | `hotel-erp-web/apps/app/eslint.config.mjs` existe |
| « 0 test E2E » | `PLAN.md` §3.2 et §4 (C10) | `apps/app/e2e/smoke.spec.ts` et `e2e/offline-isolation.spec.ts` existent |
| « i18n absent, toutes les chaînes hardcodées en français » | `PLAN.md` §3.2 | `apps/app/src/i18n/` contient `fr.json`, `en.json` et un sélecteur de langue |
| « ADR 0016 à 0022 référencés mais pas authored » | `PLAN.md` §3.5 et §4 (C8) | Les sept fichiers existent dans `docs/decisions/` |
| Source spec = `Cahier_des_Charges_..._Volume2 (3).md` | `modules/integration-matrix.md`, en-tête | Ce fichier n'a jamais existé à cet emplacement |
| Buildings / wings / floors en « future work » | `modules/01-establishments.md` | La migration `create_buildings_wings_floors` est livrée |

Deux erreurs de même nature figuraient dans `AGENTS.md` (racine) et seront corrigées lors de sa réécriture : Storybook y est documenté en détail alors que `.storybook/` n'existe pas sur disque, et le projet y est décrit comme « two-repo setup » alors qu'il s'agit d'un dépôt git unique.
