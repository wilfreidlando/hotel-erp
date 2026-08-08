# Sprints — Index des 18 sprints du plan d'exécution production-ready

> **Référence** : `docs/PLAN.md` (master plan), `docs/decisions/0030-master-execution-plan.md` (ADR).
> **Politique** : 1 sprint = 1 session = 1 conversation.
> **Effort total** : ~108 jours-homme sur 18 sprints.
> **Status convention** : ⬜ Pending | 🟧 In Progress | ✅ Done | ⏸️ Blocked

---

## Phase A — Fondations (16 j)

But : éliminer la dette bloquante, établir la gouvernance code, durcir la sécurité, poser la base de tests.

| # | Sprint | Effort | Status | Fichier |
|---|---|---|---|---|
| A1 | Stabilisation | 3 j | ✅ Done (A1.2 deferred décision prise) | [`001-sprint-a1-stabilisation.md`](./001-sprint-a1-stabilisation.md) |
| A2 | Sécurité & conformité | 3 j | ✅ Done | [`002-sprint-a2-security.md`](./002-sprint-a2-security.md) |
| A3 | Contrat API ↔ Frontend | 5 j | ✅ Done | [`003-sprint-a3-contracts.md`](./003-sprint-a3-contracts.md) |
| A4 | Base de tests | 5 j | ✅ Done | [`004-sprint-a4-tests-foundation.md`](./004-sprint-a4-tests-foundation.md) |

**Findings HOTFIX-CHECKLIST fermés en Phase A** : C3, C4, C6, C7, C8, C9, C10.

---

## Phase B — E2E workflows 🟡 → ✅ (18 j)

But : amener les 8 workflows 🟡/🟠 à ✅.

| # | Sprint | Effort | Status | Fichier |
|---|---|---|---|---|
| B1 | Folio + check-in/out | 5 j | ⬜ | [`005-sprint-b1-folio-checkinout.md`](./005-sprint-b1-folio-checkinout.md) |
| B2 | Pricing persistance | 3 j | ⬜ | [`006-sprint-b2-pricing-persistence.md`](./006-sprint-b2-pricing-persistence.md) |
| B3 | Invoice + PDF + split-billing | 5 j | ⬜ | [`007-sprint-b3-invoice-pdf.md`](./007-sprint-b3-invoice-pdf.md) |
| B4 | Réception terminal réelle | 5 j | ⬜ | [`008-sprint-b4-reception-terminal.md`](./008-sprint-b4-reception-terminal.md) |

**Findings HOTFIX-CHECKLIST fermés en Phase B** : C1, C2, C5.

---

## Phase C — Modules manquants (50 j)

But : construire les 17 modules CDC Vol.2 actuellement ❌.

| # | Sprint | Effort | Status | Fichier |
|---|---|---|---|---|
| C1 | M41 Notifications | 5 j | ⬜ | [`009-sprint-c1-notifications.md`](./009-sprint-c1-notifications.md) |
| C2 | M10 Distribution multicanale | 8 j | ⬜ | [`010-sprint-c2-distribution.md`](./010-sprint-c2-distribution.md) |
| C3 | M1 Buildings/Wings/Floors | 5 j | ⬜ | [`011-sprint-c3-buildings.md`](./011-sprint-c3-buildings.md) |
| C4 | M32 Comptabilité | 10 j | ⬜ | [`012-sprint-c4-accounting.md`](./012-sprint-c4-accounting.md) |
| C5 | M26 Fidélité + M25 Préférences | 7 j | ⬜ | [`013-sprint-c5-loyalty-preferences.md`](./013-sprint-c5-loyalty-preferences.md) |
| C6 | M27 Réputation + M28 Réclamations + M40 BI | 15 j | ⬜ | [`014-sprint-c6-reputation-complaints-bi.md`](./014-sprint-c6-reputation-complaints-bi.md) |

---

## Phase D — Transversal (14 j)

But : i18n, observabilité, RGPD.

| # | Sprint | Effort | Status | Fichier |
|---|---|---|---|---|
| D1 | i18n complet | 5 j | ⬜ | [`015-sprint-d1-i18n.md`](./015-sprint-d1-i18n.md) |
| D2 | Observabilité | 5 j | ⬜ | [`016-sprint-d2-observability.md`](./016-sprint-d2-observability.md) |
| D3 | RGPD complet | 4 j | ⬜ | [`017-sprint-d3-rgpd.md`](./017-sprint-d3-rgpd.md) |

---

## Phase E — Production readiness (10 j)

But : load tests, security audit, doc utilisateur, pilote.

| # | Sprint | Effort | Status | Fichier |
|---|---|---|---|---|
| E1 | Production readiness | 10 j | ⬜ | [`018-sprint-e1-production-readiness.md`](./018-sprint-e1-production-readiness.md) |

---

## Conventions de fichiers sprint

Chaque fichier `00X-sprint-<name>.md` contient :

1. **Header** : ID, nom, effort, dépendances, status, owner.
2. **Objectif** : ce que le sprint livre (1 paragraphe).
3. **Tâches** : liste numérotée A.B.C avec pour chaque :
   - Description
   - Fichiers à créer / modifier (chemins absolus)
   - Snippet de code (si non-trivial)
   - Tests à ajouter
   - Critère d'acceptation
4. **Quality gates** : commandes à exécuter avant merge.
5. **Commits prévus** : conventional commit messages.
6. **Livrables PR** : résumé.

---

## Workflow d'une session sprint

```
┌─────────────────────────────────────────────────────────┐
│ 1. Lire AGENT-HANDOVER.md + ce README + fichier sprint │
│ 2. Vérifier environnement (Docker up, deps installées) │
│ 3. Exécuter les tâches dans l'ordre                      │
│ 4. À chaque commit :                                    │
│    - Conventional commit + Refs: docs/sprints/00X.md   │
│ 5. À la fin du sprint :                                  │
│    - Mettre à jour HOTFIX-CHECKLIST.md (findings fermés)│
│    - Mettre à jour docs/modules/integration-matrix.md   │
│    - Quality gates verts                                  │
│    - Push + PR                                           │
│ 6. Validation humaine + passage au sprint suivant       │
└─────────────────────────────────────────────────────────┘
```

---

## Tableau récapitulatif

| Sprint | Effort cumulé | Couverture CDC | Findings fermés |
|---|---|---|---|
| A1 | 3 j | 62 % | C6, C7, C8 |
| A2 | 6 j | 62 % | C9 |
| A3 | 11 j | 62 % | C3, C4 |
| A4 | 16 j | 62 % | C10 (arch tests + coverage + E2E) |
| B1 | 21 j | 65 % | C1 |
| B2 | 24 j | 68 % | C2 |
| B3 | 29 j | 70 % | — |
| B4 | 34 j | 75 % | C5 |
| C1 | 39 j | 76 % | — |
| C2 | 47 j | 78 % | — |
| C3 | 52 j | 80 % | — |
| C4 | 62 j | 85 % | — |
| C5 | 69 j | 87 % | — |
| C6 | 84 j | 92 % | — |
| D1 | 89 j | 92 % | — |
| D2 | 94 j | 92 % | — |
| D3 | 98 j | 92 % | — |
| E1 | 108 j | **100 %** | — |