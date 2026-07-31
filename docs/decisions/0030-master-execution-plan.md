# ADR-0030 — Master Execution Plan : de l'état actuel à production-ready

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead, Lead dev backend, Lead dev frontend
- **Supersède** : aucune (premier plan d'exécution global)

## Contexte

Le projet Hotel ERP est dans un état intermédiaire :

- **Couverture fonctionnelle CDC Vol.2** : ~62 % (4 modules ✅ intégraux, 11 🟡 partiels, 17 ❌ manquants).
- **Backend Laravel 12** : 17 bounded contexts, 130+ modèles, 150+ actions, 110+ events. Architecture Clean / DDD solide (ADR-0001 à 0029). Mais dette bloquante non résolue (cf. `docs/HOTFIX-CHECKLIST.md`).
- **Frontend Next.js 15** : 26 features, 22 pages ✅, **3 pages placeholder** hardcodées (notamment `(terminal)/reception`), pas d'i18n, pas d'ESLint configuré, pas de Storybook, pas de tests E2E.
- **Workflows E2E** : 2 ✅ / 6 🟡 / 8 🟠 / 0 ❌. Aucun module complet de bout en bout à l'exception de Rooms et Housekeeping.
- **Sécurité** : RLS + Sanctum ✅ ; mais pas de CSP/HSTS/Helmet ; PII non chiffrée réellement ; throttle seulement sur `/auth/signup`.
- **Tests** : backend 54 fichiers Pest ; frontend 2 fichiers Vitest ; **aucun E2E** ; **aucun test d'architecture**.
- **Documentation** : 23 ADRs sur 29 attendus ; 8 docs modules sur 25 ; ONBOARDING/AGENTS pointent vers des fichiers restaurés récemment.

**Trois options évaluées** :

1. **Continuer au fil de l'eau** (rejetée) : chaque PR ajoute de la dette, complique la dette existante, conduit à un produit non-livrable.
2. **Réécrire from scratch** (rejetée) : l'architecture actuelle est saine, le code est bon en moyenne. Réécrire gaspillerait 12 semaines de travail.
3. **Plan d'exécution progressif structuré** (retenu) : traiter la dette critique d'abord, puis compléter les workflows 🟡, puis construire les modules manquants, puis hardening. Cf. section "Décision".

## Décision

On adopte un **plan d'exécution en 5 phases (A → E), 18 sprints, ~108 jours-homme** pour amener le produit à production-ready.

### Principes non-négociables

1. **Une session par sprint**. Validation humaine à chaque fin de sprint. Pas de batch de plusieurs sprints en silence.
2. **Pas de régression** : chaque sprint doit laisser `php artisan test`, `pnpm typecheck`, `pnpm lint` (post A1.6), `pnpm test`, et le smoke-test `scripts/smoke-test-reservations.php` au vert.
3. **Documentation同步** : tout changement de code doit être reflété dans `docs/PLAN.md`, `docs/HOTFIX-CHECKLIST.md`, la matrice d'intégration, et si architectural, un nouvel ADR.
4. **Pas de dette cachée** : pas de `as any`, `as unknown as` non-justifié, `// TODO`, `console.log`, code commenté, magic numbers. Justifié par `tests/arch/architecture.test.ts`.
5. **Spec d'abord, code ensuite** : chaque tâche référence soit le CDC Vol.2, soit un ADR, soit un module doc. Pas d'invention silencieuse.

### Phases

| Phase | Sprints | Effort | Objectif |
|---|---|---|---|
| **A — Fondations** | A1 → A4 | 16 j | Stabilité, dette critique, sécurité, contrats, base de tests |
| **B — E2E workflows** | B1 → B4 | 18 j | 8 workflows 🟡/🟠 → ✅ bout en bout |
| **C — Modules manquants** | C1 → C6 | 50 j | Couvrir les 17 modules ❌ du CDC |
| **D — Transversal** | D1 → D3 | 14 j | i18n, observabilité, RGPD |
| **E — Production** | E1 | 10 j | Load tests, security audit, doc utilisateur, pilote |

### Sprints

```
Phase A (Fondations)              Phase B (E2E workflows)
A1 Stabilisation            3j   B1 Folio + check-in/out       5j
A2 Sécurité & conformité    3j   B2 Pricing persistance        3j
A3 Contrat API/Front        5j   B3 Invoice + PDF + split      5j
A4 Base de tests            5j   B4 Réception terminal réelle  5j

Phase C (Modules manquants)
C1 M41 Notifications        5j
C2 M10 Distribution          8j
C3 M1 Buildings/Wings/Floors 5j
C4 M32 Comptabilité         10j
C5 M26 Fidélité + M25 Préfs  7j
C6 M27 Réputation + M28 + M40 15j

Phase D (Transversal)
D1 i18n complet             5j
D2 Observabilité (Sentry)   5j
D3 RGPD complet             4j

Phase E (Production)
E1 Production readiness    10j
```

**Total : 18 sprints / ~108 jours-homme**.

### Critères "production-ready"

Le produit est déclaré **production-ready** quand :

| Critère | Métrique | Source |
|---|---|---|
| Couverture fonctionnelle CDC Vol.2 | ≥ 95 % | `docs/modules/integration-matrix.md` |
| Workflows E2E 🟠/❌ | 0 restant | `docs/PLAN.md` section 6 |
| Tests backend | ≥ 80 % coverage, 0 régression | `phpunit.xml <coverage>` + CI gate |
| Tests frontend | ≥ 80 % coverage | `vitest.unit.config.ts` + CI gate |
| Tests E2E (Playwright) | ≥ 10 scénarios critiques (login, check-in, POS sale, check-out, housekeeping) | `apps/app/e2e/` |
| Architecture tests | 100 % green | `tests/arch/architecture.test.ts` |
| Sécurité headers | CSP, HSTS, X-Frame-Options, X-Content-Type-Options | Middleware Laravel + `next.config.mjs` |
| RGPD | Right-to-be-forgotten + data export + retention auto | Sprint D3 |
| Observabilité | Sentry backend + frontend, correlation ID bout-en-bout | Sprint D2 |
| i18n | ≥ 4 langues (FR, EN, ES, AR) | Sprint D1 |
| Documentation | 100 % modules CDC documentés, 100 % ADRs à jour | `docs/modules/*.md` + `docs/decisions/*.md` |
| Performance | p95 < 200 ms sur les endpoints critiques (rooms-rack, reservations list, quote) | k6 dans E1 |
| Multi-tenant | Tests cross-tenant verts | Pest |
| Audit log | Append-only monthly partitionné, viewer UI | Sprint A2 + D2 |
| Idempotence offline | UUID v7 + Lamport + tests | Sprint A4 + B4 |

### Politique de merge

- **Default branch** : `main`. Jamais de push direct.
- **Feature branches** : `feat/<scope>/<short-description>` ou `chore/<scope>/<short-description>`.
- **Conventional commits** : `feat:`, `fix:`, `chore:`, `refactor:`, `docs:`, `test:`.
- **PR** : CI green + review pair + référence au sprint (`Refs: docs/sprints/001-sprint-a1-stabilisation.md`).
- **Pas de squash** : commits atomiques pour traçabilité.
- **Pas de force push** après review.

## Conséquences

### Positives

- **Prévisibilité** : 108 j-h connu à l'avance, décomposé en sprints validables.
- **Réversibilité** : chaque sprint est une amélioration nette, pas de régression.
- **Documentation vivante** : le plan est versionné, tout agent peut reprendre.
- **Gouvernance** : ADRs manquants comblés en A1, contrats API/Front alignés en A3.
- **Sécurité renforcée** : headers + chiffrement PII + rate limiting + RBAC renforcé en A2.
- **Base de tests** : architecture tests Pest + Vitest + E2E Playwright installés en A4, utilisés dans tous les sprints suivants.

### Négatives (assumées)

- **Sprint A1 ne livre aucune fonctionnalité visible utilisateur**. Critique pour les stakeholders court-termistes → communication : "la stabilité du produit est une fonctionnalité".
- **Phase A monopolise 16 jours-homme avant la première amélioration business**. Trade-off accepté : éviter l'effet "on construit sur du sable".
- **Sprint B1 (Folio) est sous-estimé** (probablement 7 j réels vs 5 j estimés). À re-estimer après A terminé.

### Alternatives considérées

- **Livraison "feature-first"** (rejetée) : on livre Module 14 puis Module 41 puis Module 32. Mais les modules 🟡 partagent les mêmes bugs (C1–C9), on les reproduit 17 fois. Plus lent au global.
- **Big-bang refacto** (rejetée) : 30 jours pour réécrire la dette. Trop risqué, le code est globalement bon.
- **Externaliser Phase A** (rejetée) : faire appel à un consultant senior pour stabiliser. Manque de connaissance métier, perte de propriété intellectuelle.

## Liens

- ADR-0001 (tech stack)
- ADR-0002 (multi-tenant isolation)
- ADR-0003 (UUID v7)
- ADR-0004 (Lamport clock)
- ADR-0005 (API response format)
- ADR-0007 (audit log append-only)
- ADR-0013 (strategic roadmap)
- `docs/PLAN.md` — plan d'exécution détaillé
- `docs/HOTFIX-CHECKLIST.md` — bugs critiques à résoudre
- `docs/AGENT-HANDOVER.md` — onboarding de tout nouvel agent
- `docs/sprints/README.md` — index des 18 sprints