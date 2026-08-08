# PLAN — Plan d'exécution production-ready

> **Statut** : Accepté (cf. ADR-0030)
> **Date d'émission** : 2026-07-30
> **Auteur** : Tech Lead
> **Cible** : amener le Hotel ERP SaaS de l'état actuel (~62 % couverture CDC Vol.2) à production-ready (≥95 % couverture, sécurité durcie, observabilité, i18n, tests E2E)

---

## Table des matières

1. [Résumé exécutif](#1-résumé-exécutif)
2. [Définition de "production-ready"](#2-définition-de-production-ready)
3. [État actuel (audit 2026-07-30)](#3-état-actuel-audit-2026-07-30)
4. [Findings critiques (à traiter AVANT tout)](#4-findings-critiques-à-traiter-avant-tout)
5. [Roadmap 5 phases / 18 sprints](#5-roadmap-5-phases--18-sprints)
6. [Backlog modules CDC Vol.2](#6-backlog-modules-cdc-vol2)
7. [Politique de livraison](#7-politique-de-livraison)
8. [Critères de succès](#8-critères-de-succès)

---

## 1. Résumé exécutif

Le projet Hotel ERP est un SaaS multi-tenant offline-first pour hôtels, chaînes, resorts, résidences. Il implémente 42 modules du CDC Vol.2 (Oracle Opera PMS, Mews, Cloudbeds competitors). L'architecture (Laravel 12 + Next.js 15 + PowerSync + Postgres RLS) est solide mais l'exécution est incomplète :

- **62 %** des modules CDC couverts (intégralement ou partiellement).
- **17 modules** jamais construits (M10 distribution, M26 fidélité, M32 comptabilité, M35 RH, M36 sécurité physique, M37 RSE, M38 marketing, M39 documents, M40 BI, etc.).
- **Dette critique** : migration Lamport dupliquée, page terminal hardcodée, contrats API ↔ frontend désalignés, 0 test E2E, 0 test d'architecture, pas de headers de sécurité.
- **Tests** : backend 54 fichiers, frontend 2 fichiers, 0 E2E.

Le plan propose **18 sprints en 5 phases**, totalisant **~108 jours-homme**, pour atteindre production-ready. Chaque sprint est validé par un humain avant passage au suivant.

---

## 2. Définition de "production-ready"

Le produit est **production-ready** quand TOUS ces critères sont satisfaits (cf. ADR-0030 §"Critères production-ready") :

| # | Critère | Métrique | Source |
|---|---|---|---|
| 1 | Couverture fonctionnelle CDC Vol.2 | ≥ 95 % | `docs/modules/integration-matrix.md` |
| 2 | Workflows E2E 🟠/❌ | 0 restant | Cette doc, section 6 |
| 3 | Tests backend | ≥ 80 % coverage, 0 régression | `phpunit.xml <coverage>` |
| 4 | Tests frontend | ≥ 80 % coverage | `vitest.unit.config.ts` |
| 5 | Tests E2E | ≥ 10 scénarios critiques | `apps/app/e2e/` |
| 6 | Architecture tests | 100 % green | `tests/arch/architecture.test.ts` |
| 7 | Headers sécurité | CSP, HSTS, X-Frame-Options, X-Content-Type-Options | Sprint A2 |
| 8 | RGPD | Right-to-be-forgotten, data export, retention | Sprint D3 |
| 9 | Observabilité | Sentry backend + frontend, correlation ID | Sprint D2 |
| 10 | i18n | ≥ 4 langues (FR, EN, ES, AR) | Sprint D1 |
| 11 | Documentation | 100 % modules CDC documentés | `docs/modules/*.md` |
| 12 | Performance | p95 < 200 ms endpoints critiques | Sprint E1 |
| 13 | Multi-tenant | Tests cross-tenant verts | Pest |
| 14 | Audit log | Append-only partitionné, viewer UI | Sprint A2 + D2 |
| 15 | Idempotence offline | UUID v7 + Lamport + tests | Sprint A4 + B4 |

---

## 3. État actuel (audit 2026-07-30)

### 3.1 Backend (`hotel-erp-api/`)

| Aspect | État |
|---|---|
| Bounded contexts | 17 (Billing, Configuration, Establishment, Guest, Housekeeping, Identity, Integration, Inventory, Maintenance, Pos, Purchasing, Rate, Reservation, Room, RoomCategory, Services, Subscription, Support) |
| Modèles Eloquent | 130+ |
| Actions (single-responsibility business logic) | 150+ |
| Domain Events | 110+ |
| Controllers | 70+ |
| Migrations | 78 |
| Tests Pest | 54 fichiers (22 Feature + 32 Unit + 0 Architecture) |
| ADRs | 29 documents |
| AdRs manquants | 0016, 0017, 0018, 0019, 0020, 0021, 0022 (référencés mais pas authored) |

### 3.2 Frontend (`hotel-erp-web/`)

| Aspect | État |
|---|---|
| Pages Next.js | 90+ (route groups : `(auth)`, `(backoffice)`, `(terminal)`, `(platform)`, `dashboard`, `onboarding`, `signup`) |
| Pages réelles (data-driven) | 22 ✅ |
| Pages placeholder (hardcoded) | **3** ❌ : `(terminal)/reception`, `(backoffice)/pos/page.tsx` (gateway), `(terminal)/housekeeping` |
| Features feature-first | 26 |
| Architecture Clean respectée | **Partiel** — seul `maintenance` a un `domain/` ; aucun feature n'a un `application/` ; la plupart mettent tout dans `presentation/` ou en flat |
| API client (`@hotel-erp/api-client`) | 25 modules, ~275 méthodes typées |
| PowerSync schema | Défini pour 5 tables (rooms, roomCategories, maintenanceTickets, ratePlans, establishments) |
| PowerSync repositories | Implémenté seulement pour `rooms` |
| i18n | **Absent** — toutes les chaînes sont hardcodées en français |
| ESLint / Prettier | **Non configurés** (annoncé dans AGENTS.md mais pas implémenté) |
| Storybook | **Annoncé mais absent** sur disque |
| Tests E2E (Playwright) | **0 fichier** |
| Tests unitaires | 2 fichiers seulement |

### 3.3 Workflows E2E

| # | Workflow | État | Bloqué par |
|---|---|---|---|
| a | Check-in guest | 🟡 | Pas de `Folio` aggregate, pas d'endpoint `POST /reservations/{id}/check-in` |
| b | Check-out guest | 🟡 | Idem a |
| c | Create reservation (quote→confirm→guarantee) | 🟠 | Pricing non persisté dans `CreateReservationAction` |
| d | Walk-in reservation | 🟠 | Source `WALK_IN` pas dans l'enum `CreateReservationRequest` |
| e | No-show | 🟡 | `MarkNoShowAction` ne poste pas de frais (M14 pas construit) |
| f | Late check-out | 🟠 | `ExtendStayAction` ne recalcule pas le prix ; `EarlyLatePolicy` jamais consommé |
| g | Room status change | ✅ | — |
| h | Housekeeping task | ✅ | — |
| i | Maintenance ticket | ✅ | — |
| j | POS sale (settle) | 🟡 | 3 contract bugs (voir HOTFIX-CHECKLIST) |
| k | Payment | 🟡 | `RecordPaymentAction` exige `folio_id` OU `invoice_id` ; pas de folio → casse |
| l | Invoice + PDF | 🟠 | `CreateInvoiceAction::resolveLines` est un TODO stub ; pas de PDF (Browsershot non installé) |
| m | Rate plan pricing | 🟠 | Idem c (calculé mais pas persisté) |
| n | Group booking | 🟠 | Pas de `CreateGroupReservationAction` |
| o | Room transfer | 🟡 | Drift `new_room_id` ↔ `to_room_id` |
| p | Guest profile (CDP) | 🟠 | Pas de preferences/segments/loyalty/anonymize endpoints |

**Score** : 2 ✅ / 6 🟡 / 8 🟠 / 0 ❌. **Aucun workflow M14/M30 (check-in, facturation) ne fonctionne end-to-end.**

### 3.4 Sécurité

| Aspect | État |
|---|---|
| RLS Postgres | ✅ 47 tables avec `ENABLE ROW LEVEL SECURITY`, 35 avec `FORCE ROW LEVEL SECURITY` |
| Sanctum | ✅ Token user + terminal séparés |
| Audit log append-only | ✅ Migration `2026_07_12_000001_create_audit_logs_table` |
| Rate limiting | 🟡 Seulement `/auth/signup` (10/h). Manque login, password reset, invitations accept |
| CSP / HSTS / X-Frame-Options / X-Content-Type-Options | ❌ Absents |
| PII encryption | 🟠 `Guest::$hidden = ['id_document_encrypted']` mais le cast `encrypted` n'est pas appliqué dans `$casts` |
| CSRF | N/A (API bearer-only) |
| CORS | ✅ Configuré pour localhost:3000-3003 |
| Force HTTPS | ✅ En staging/prod |
| 2FA / MFA | ✅ TOTP natif |

### 3.5 Documentation

| Type | État |
|---|---|
| ADRs | 23 sur 29 attendus (0016-0022 manquants) |
| Modules docs | 8 sur 25 attendus |
| Spec docs Vol.1/2/3 | Restaurés dans `docs/specs/` (juillet 2026) |
| ONBOARDING.md | 🟡 Pointe vers spec docs qui ont été supprimés puis restaurés — à mettre à jour |
| Matrice d'intégration | 🟡 Datée 2026-07-17, à actualiser après chaque sprint |

---

## 4. Findings critiques (à traiter AVANT tout)

Référence : `docs/HOTFIX-CHECKLIST.md` (10 findings bloquants).

| ID | Description | Sprint |
|---|---|---|
| **C1** | Pas d'agrégat `Folio` (table, modèle, controller). Toutes les colonnes `folio_id` pointent vers du vide. Bloque check-in, check-out, facturation. | B1 |
| **C2** | `CreateReservationAction` écrit `total_amount: 0`. Prix calculé jamais persisté. Bloque facturation. | B2 |
| **C3** | 3 contract bugs POS (`SettlePosSaleAction` direct-channel casse, `SettleModal` envoie `OTHER`, `sendLinesToKitchen`/`markLineServed` 404). | A3 |
| **C4** | 3 input drifts API ↔ Frontend (transfer/extend/takeGuarantee). | A3 |
| **C5** | Page `(terminal)/reception` est un placeholder hardcodé. | B4 |
| **C6** | Migration `lamport_counters` dupliquée — `migrate:fresh` casse après 2026-07-14. | A1 |
| **C7** | `GenerateDailyHousekeepingPlanAction` lit `Reservation::checked_out_at` qui n'existe pas. | A1 ou B1 |
| **C8** | 6 ADRs référencés mais inexistants. | A1 |
| **C9** | Aucun header de sécurité (CSP/HSTS/Helmet). | A2 |
| **C10** | Pas de tests E2E, pas d'architecture tests Pest, pas de coverage gate. | A4 |

---

## 5. Roadmap 5 phases / 18 sprints

### Phase A — Fondations (16 j, sprints A1 → A4)

**Objectif** : éliminer la dette bloquante, établir la gouvernance code, durcir la sécurité, poser la base de tests.

| Sprint | Nom | Effort | Dépendance |
|---|---|---|---|
| **A1** | Stabilisation | 3 j | — |
| **A2** | Sécurité & conformité | 3 j | A1 |
| **A3** | Contrat API ↔ Frontend | 5 j | A1 |
| **A4** | Base de tests | 5 j | A1, A3 |

**Livrable Phase A** :
- `php artisan migrate:fresh --seed` vert.
- 7 nouveaux ADRs (0016-0022).
- CSP/HSTS/HSTS/Helmet actifs.
- 3 input drifts corrigés, 3 contract bugs POS corrigés.
- `tests/Architecture/` créé (Pest Arch).
- Coverage gate 80 % actif backend + frontend.
- ESLint + Prettier + husky actifs.
- 0 régression sur les tests existants.

### Phase B — E2E workflows 🟡 → ✅ (18 j, sprints B1 → B4)

**Objectif** : amener les 8 workflows 🟡/🟠 à ✅. Focus : Module 14 (check-in/out + folio), pricing persistance, facturation + PDF, réception terminal réelle.

| Sprint | Nom | Effort | Dépendance |
|---|---|---|---|
| **B1** | Folio + check-in/out | 5 j | A |
| **B2** | Pricing persistance | 3 j | A |
| **B3** | Invoice + PDF + split-billing | 5 j | B1 |
| **B4** | Réception terminal réelle | 5 j | B1, B2 |

**Livrable Phase B** : tous les workflows E2E marqués ✅ dans la matrice d'intégration. Couvre 75 % du CDC Vol.2.

### Phase C — Modules manquants (50 j, sprints C1 → C6)

**Objectif** : construire les 17 modules CDC Vol.2 actuellement ❌.

| Sprint | Module CDC | Effort | Dépendance |
|---|---|---|---|
| **C1** | M41 Notifications | 5 j | A (events déjà émis) |
| **C2** | M10 Distribution multicanale | 8 j | B (a besoin de rate plans stables) |
| **C3** | M1 Buildings/Wings/Floors | 5 j | A |
| **C4** | M32 Comptabilité | 10 j | B3 (a besoin de facturation stable) |
| **C5** | M26 Fidélité + M25 Préférences | 7 j | A |
| **C6** | M27 Réputation + M28 Réclamations + M40 BI | 15 j | B, C4 |

**Livrable Phase C** : 92 % du CDC Vol.2 couvert.

### Phase D — Transversal (14 j, sprints D1 → D3)

**Objectif** : i18n, observabilité, RGPD.

| Sprint | Nom | Effort | Dépendance |
|---|---|---|---|
| **D1** | i18n complet (next-intl + 4 langues) | 5 j | C1 (UI stable) |
| **D2** | Observabilité (Sentry + correlation ID) | 5 j | A |
| **D3** | RGPD complet (oubli, export, retention) | 4 j | B |

### Phase E — Production readiness (10 j, sprint E1)

**Objectif** : load tests, security audit externe, doc utilisateur, pilote.

| Sprint | Nom | Effort |
|---|---|---|
| **E1** | Production readiness | 10 j |

**Livrable Phase E** : produit production-ready. 100 % des critères ADR-0030 satisfaits.

---

## 6. Backlog modules CDC Vol.2

État au 2026-07-30, après audit détaillé.

| # | Module CDC | Backend | API client | Front | État global |
|---|---|---|---|---|---|
| M1 | Établissements | ✅ | ✅ | 🟡 | 🟡 |
| M2 | Rooms | ✅ | ✅ | ✅ | ✅ |
| M3 | Catégories | ✅ | ✅ | ✅ | ✅ |
| M4 | Identité & sécurité | ✅ | ✅ | ✅ | ✅ |
| M5 | Intégrations | ✅ | ✅ | ✅ | ✅ |
| M6 | Configuration | ✅ | ✅ | 🟡 | 🟡 |
| M7 | Abonnements SaaS | ✅ | ✅ | 🟡 | 🟡 |
| M8 | Tarification & yield | ✅ | ✅ | ✅ | ✅ |
| M9 | Réservations | ✅ | ✅ | 🟡 | 🟡 (c, d, f bugs) |
| M10 | Distribution multicanale | ❌ | ❌ | ❌ | ❌ → **C2** |
| M11 | Booking Engine public | ❌ | ❌ | ❌ | ⚪ hors-scope V1 |
| M12 | Agences / Contrats | ❌ | ❌ | ❌ | ❌ (Phase 5) |
| M13 | Sales CRM | ❌ | ❌ | ❌ | ❌ (Phase 5) |
| M14 | Check-in/out + folio | 🟠 | ✅ | 🟠 | 🟠 → **B1** |
| M15 | Housekeeping | ✅ | ✅ | ✅ | ✅ |
| M16 | Maintenance | ✅ | 🟡 | ✅ | 🟡 (syncTickets throws) |
| M17 | Minibar | ✅ | ✅ | 🟡 | 🟡 |
| M18 | Blanchisserie | ✅ | ✅ | 🟡 | 🟡 |
| M19 | POS Restaurant/Bar | ✅ | ✅ | 🟡 | 🟡 (3 contract bugs C3) |
| M20 | Room service | ✅ | ✅ | 🟡 | 🟡 |
| M21 | Spa / Piscine | ✅ | ✅ | 🟡 | 🟡 |
| M22 | Salles de conférence | ✅ | ✅ | 🟡 | 🟡 |
| M23 | Événements | ✅ | ✅ | 🟡 | 🟡 |
| M24 | CRM/CDP | ✅ | ✅ | 🟡 | 🟡 |
| M25 | Préférences client | 🟠 | ❌ | ❌ | 🟠 → **C5** |
| M26 | Fidélité | ❌ | ❌ | ❌ | ❌ → **C5** |
| M27 | Réputation | ❌ | ❌ | ❌ | ❌ → **C6** |
| M28 | Réclamations | ❌ | ❌ | ❌ | ❌ → **C6** |
| M29 | Self-service guest | ❌ | ❌ | ❌ | ⚪ hors-scope V1 |
| M30 | Facturation | ✅ | ✅ | 🟡 | 🟡 → **B3** |
| M31 | Caisse | ✅ | ✅ | 🟡 | 🟡 |
| M32 | Comptabilité | ❌ | ❌ | ❌ | ❌ → **C4** |
| M33 | Achats | ✅ | ✅ | 🟡 | 🟡 |
| M34 | Stocks | ✅ | ✅ | 🟡 | 🟡 |
| M35 | RH | ❌ | ❌ | ❌ | ❌ (Phase 5+) |
| M36 | Sécurité physique | ❌ | ❌ | ❌ | ❌ (Phase 5+) |
| M37 | RSE | ❌ | ❌ | ❌ | ❌ (Phase 5+) |
| M38 | Marketing automation | 🟠 | ❌ | ❌ | 🟠 (Phase 5+) |
| M39 | Documents | ❌ | ❌ | ❌ | ❌ (Phase 5+) |
| M40 | BI & reporting | ❌ | ❌ | ❌ | ❌ → **C6** |
| M41 | Centre de notifications | 🟠 | ❌ | ❌ | 🟠 → **C1** |
| M42 | IA | ❌ | ❌ | ❌ | ⚪ hors-scope V1 |

---

## 7. Politique de livraison

### 7.1 Branches & commits

- **Default branch** : `main`. Jamais de push direct.
- **Feature branch** : `feat/<scope>/<short-description>` ou `chore/<scope>/<short-description>`.
- **Conventional commits** : `feat:`, `fix:`, `chore:`, `refactor:`, `docs:`, `test:`. Scope obligatoire : `(rooms)`, `(reservation)`, etc.
- **Pas de squash**, **pas de force push** après review.
- **Commit atomique** : une tâche = un commit (ou plus si trop gros).

### 7.2 Pull Requests

- **Titre** : référence au sprint + scope. Ex : `chore(stabilisation): merge duplicate lamport_counters migrations (Refs: docs/sprints/001-sprint-a1-stabilisation.md)`.
- **Description** :
  - Résumé 1-2 phrases.
  - Liste des tâches accomplies (cocher les items du sprint).
  - Screenshots si UI.
  - Quality gates passants (tableau avec ✅).
  - Refs au sprint doc + ADR.
- **Reviewers** : 1 pair minimum (lead dev backend ou frontend selon le scope).
- **CI** : Pint + PHPStan + Pest + Next.js build + ESLint + Vitest + Playwright (post A4) doivent passer.

### 7.3 Qualité (qualité-gates obligatoires avant merge)

```bash
# Backend
cd hotel-erp-api
composer install
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
php artisan test --parallel
docker compose -f ../docker-compose.api.yml up -d
docker exec hotel-erp-api php scripts/smoke-test-reservations.php

# Frontend
cd hotel-erp-web
pnpm install
pnpm lint
pnpm typecheck
pnpm test
pnpm build
```

### 7.4 Une session par sprint

Chaque sprint est **une session** (= une conversation). Au début d'une nouvelle session :

1. L'agent lit `docs/AGENT-HANDOVER.md` (~5 min).
2. L'agent ouvre le fichier sprint courant (`docs/sprints/00X-...md`).
3. L'agent vérifie l'environnement (Docker up, deps installées).
4. L'agent exécute les tâches dans l'ordre.
5. L'agent commit + push + ouvre la PR.
6. L'agent met à jour la matrice d'intégration.
7. **Session suivante** : revue + validation humaine + passage au sprint suivant.

---

## 8. Critères de succès

### 8.1 Par sprint

| Type | Critère |
|---|---|
| Code | Toutes les tâches cochées ✅ |
| Code | 0 régression sur `php artisan test` + `pnpm test` |
| Code | 0 warning Pint + PHPStan + ESLint + TypeScript |
| Code | Smoke-test reservations + housekeeping verts |
| Doc | Matrice d'intégration mise à jour |
| Doc | `docs/HOTFIX-CHECKLIST.md` à jour (si finding fermé) |
| Doc | Nouvel ADR créé si décision architecturale |
| Process | PR mergée sur `main` |
| Process | Commit messages conventional + atomic |

### 8.2 Par phase

Voir section 2 ("définition production-ready") pour les critères globaux. Chaque phase a un livrable nommé.

### 8.3 Production-ready final

Cf. section 2. **Le produit n'est pas production-ready tant que les 15 critères ne sont pas tous satisfaits.**

---

## Annexes

- `docs/HOTFIX-CHECKLIST.md` — les 10 findings critiques détaillés (chacun avec : description, impact, fichiers concernés, fix proposé, sprint d'appartenance).
- `docs/AGENT-HANDOVER.md` — guide d'onboarding pour tout nouvel agent.
- `docs/sprints/README.md` — index des 18 sprints.
- `docs/sprints/00X-...md` — détail d'implémentation par sprint.
- `docs/decisions/0030-master-execution-plan.md` — ADR du plan.
- `docs/modules/integration-matrix.md` — matrice mise à jour à chaque sprint.
- `docs/specs/01-functional-volume-1.docx` — spec fonctionnelle Vol.1.
- `docs/specs/02-functional-volume-2-screens-journeys.docx` — spec fonctionnelle Vol.2 (42 modules).
- `docs/specs/03-technical-volume-3-architecture.docx` — spec technique Vol.3.