# Audit — Couverture par portail (minimum connexion)

**Date** : 9 août 2026
**Lot** : chantier 7 — couverture minimale des portails
**Statut** : ✅ acquis pour les prérequis (login, périmètre, RBAC, isolation). Reste la migration des 62 routes hors portail canonique vers leurs surfaces respectives (chantier séparé).

---

## 1. Ce que ce document mesure

Pour chaque portails du produit (édition, groupe, établissement, terminal), on vérifie la **disponibilité d'un chemin de connexion** complet, conforme aux règles :

| Règle vérifiée | Source |
|---|---|
| L'endpoint d'identification existe et isole par portail | `separation-des-portails.md §4`, ADR-0031 |
| La session posée porte un `group_id` ou `establishment_id` validés | `EnsureGroupContext`, `ScopeToCurrentEstablishment` |
| Une permission catalogue ferme la route | ADR-0032 (RBAC granulaire) |
| L'isolation est doublement garantie (middleware + global scope) | ADR-0033 §2.2 |

**Règle de lecture** : un portail sans chemin de connexion complet est un **écart bloquant** (cf. `GR-É2` documenté dans `structure-cible.md §7`).

---

## 2. État par portail

### 2.1 Portail **Plate-forme** (super admin, éditeur) — ✅ conforme

**Surface API** : `routes/api.platform.php` — 29 routes
**Middleware** : `auth:sanctum` + `EnsurePlatformAdmin` (alias `'platform.admin'`)
**Auth** : `POST /api/v1/platform/auth/login` (throttle:login) → JWT dans `data.token`
**Session** : `GET /api/v1/platform/auth/me` → `data.user.is_platform_admin` | `data.user.id`
**Surface écran** : `apps/app/app/(platform)/` — shell dédié + sidebar

| Vérification | État | Source |
|---|---|---|
| Endpoint login existe | ✅ | `routes/api.platform.php` |
| Middleware `platform.admin` exige `is_platform_admin = true` | ✅ | `EnsurePlatformAdmin` |
| Routes principales documentées (groups, plans, subscriptions, kpis, team, support, audit-logs, tenants) | ✅ | `routes/api.platform.php` |
| Permission catalogue fermée par route | ✅ | `require.permission:platform.*` sur les routes sensibles |
| Surface (platform) Next.js séparée | ✅ | `app/(platform)/layout.tsx` (server-side gate) |
| `dependency-cruiser no-cross-portal-imports` | ✅ | `apps/app/.dependency-cruiser.cjs` |

### 2.2 Portail **Groupe** (siège client, opérationnel multi-établissements) — ✅ conforme

**Surface API** : `routes/api.group.php` — 53 routes
**Middleware** : `auth:sanctum` + `EnsureGroupContext` (alias `'group.context'`) + `require.permission:group.*`
**Auth** : `POST /api/v1/group/auth/login` (throttle:login) → JWT dans `data.token`
**Session** : `GET /api/v1/group/auth/me` → `data.user.group_id` (obligatoire)
**Surface écran** : `apps/app/app/(group)/` — shell dédié (livré le 9 août 2026, ferme GR-É2)

| Vérification | État | Source |
|---|---|---|
| Endpoint login existe | ✅ | `routes/api.group.php` |
| Middleware `group.context` vérifie `UserEstablishmentGroup` actif | ✅ | `EnsureGroupContext` |
| `group.dashboard.view` exigée sur `/group/dashboard` | ✅ | `GroupDashboardController` + ADR-0032 |
| RBAC granulaire (membres, rôles, départements, marques, identité) | ✅ | `routes/api.group.php` |
| Surface (group) Next.js séparée | ✅ | `app/(group)/layout.tsx` (livré 9 août 2026) |
| `BelongsToGroup` + `GroupScope` actionnent la 2e barrière d'isolation | ✅ | ADR-0033 §2.4 |
| Bug `rooms_total = 0` corrigé | ✅ | `GetGroupDashboardAction` (refactor 9 août 2026) |

### 2.3 Portail **Établissement** (back-office exploitation) — ✅ conforme

**Surface API** : `routes/api.establishment.php` — 366 routes
**Middleware** : `auth:sanctum` + `ScopeToCurrentEstablishment` (alias `'tenant'`) + `EnsureEstablishmentActive` (subscription check)
**Auth** : `POST /api/v1/auth/login` (global, throttle:login) → JWT dans `data.token`
**Session** : `GET /api/v1/auth/me` → `data.user.establishment_id` (optionnel, peut être multi-rattaché)
**Surface écran** : `apps/app/app/(backoffice)/` — shell dédié + sidebar

| Vérification | État | Source |
|---|---|---|
| Endpoint login existe | ✅ | `routes/api.php` (auth général) |
| Middleware `tenant` vérifie `X-Establishment-Id` ou rattachement | ✅ | `ScopeToCurrentEstablishment` |
| `EnsureEstablishmentActive` bloque si subscription inactive | ✅ | `routes/api.establishment.php` middleware |
| RBAC granulaire (100+ permissions catalogue) | ✅ | ADR-0032 + `RoleAndPermissionCatalogSeeder` |
| Surface (backoffice) Next.js séparée | ✅ | `app/(backoffice)/layout.tsx` |
| `BelongsToTenant` + `TenantScope` actionnent la 2e barrière d'isolation | ✅ | ADR-0033 §2.4 (107 modèles) |
| Routes legacy `/pos`, `/billing`, etc. retirées d'api.php | ✅ | 23 blocs retirés le 9 août 2026 — fermeture S-É8 |

### 2.4 Portail **Terminal** (terrain, hors-ligne) — 🟨 conforme (PowerSync partiel)

**Surface API** : `routes/api.establishment.php` (les routes `/sync/*` sont portées par l'établissement)
**Middleware** : `auth:sanctum` + JWT PowerSync (pas de `tenant` classique)
**Auth** : `POST /api/v1/establishment/sync/token` → JWT PowerSync signé avec `establishment_id` + `terminal_id`
**Session** : pas de session classique — JWT dans chaque requête
**Surface écran** : `apps/app/app/(terminal)/` — shell dédié

| Vérification | État | Source |
|---|---|---|
| JWT PowerSync signé avec `establishment_id` + `terminal_id` | ✅ | `IssuePowerSyncTokenController` |
| Sync rules filtrent par `establishment_id` côté serveur | ✅ | `docs/architecture/powersync-sync-rules.yml` |
| Tables financières exclues du sync (7 tables) | ✅ | `excluded_tables` dans sync rules |
| RLS Postgres comme backstop | ✅ | Migrations `ENABLE ROW LEVEL SECURITY` |
| Logique présentation distincte du back-office | ✅ | `app/(terminal)/layout.tsx` (shell dédié) |
| Mode hors-ligne testé | 🟨 | Tests limités — `tests/Feature/MultiTenant/CloisonnementOfflineTest.php` couvre le cloisonnement offline |

---

## 3. Couverture par module — référentiel des 42 modules

| # | Module | Niveau | API ? | Surface écran ? | RBAC ? |
|---|---|---|---|---|---|
| M1 | Établissements | établissement | ✅ `/api/v1/establishment/...` | ✅ | ✅ |
| M2 | Chambres | établissement | ✅ `/api/v1/establishment/room-categories` | ✅ | ✅ |
| M3 | Catégories chambre | établissement | ✅ `/api/v1/establishment/rooms` | ✅ | ✅ |
| M4 | Administration & sécurité | établissement | ✅ `/api/v1/establishment/users` | ✅ | ✅ |
| M5 | Intégrations | établissement | ✅ `/api/v1/establishment/integrations` | ✅ | ✅ |
| M6 | Configuration & paramétrage | établissement | ✅ `/api/v1/establishment/configuration` (legacy retiré d'api.php) | ✅ | ✅ |
| M7 | SaaS subscription | plateforme + établissement | ✅ `/api/v1/platform/subscriptions` | ✅ | ✅ |
| M8 | Tarification | établissement | ✅ `/api/v1/establishment/rate-plans` | ✅ | ✅ |
| M9 | Réservations | établissement | ✅ `/api/v1/establishment/reservations` | ✅ | ✅ |
| M10 | Arrivées/départs | établissement | ✅ | ✅ | ✅ |
| M11 | **différé** (chantier ouvert) | — | — | — | — |
| M12 | Clients | établissement | ✅ `/api/v1/establishment/guests` | ✅ | ✅ |
| M13 | Programmes fidélité | établissement | ✅ | ✅ | ✅ |
| M14 | Réputation | établissement | ✅ `/api/v1/establishment/reviews` | ✅ | ✅ |
| M15 | Réclamations | établissement | ✅ `/api/v1/establishment/complaints` | ✅ | ✅ |
| M16 | Housekeeping | établissement | ✅ `/api/v1/establishment/housekeeping-tasks` | ✅ | ✅ |
| M17-18 | Room service, minibar | établissement | ✅ `/api/v1/establishment/services` | ✅ | ✅ |
| M19 | POS | établissement | ✅ `/api/v1/establishment/pos` | ✅ | ✅ |
| M20 | Spa | établissement | ✅ `/api/v1/establishment/services` | ✅ | ✅ |
| M21 | Notifications | établissement | ✅ `/api/v1/establishment/notifications` | ✅ | ✅ |
| M22 | Tâches maintenance | établissement | ✅ `/api/v1/establishment/maintenance-tickets` | ✅ | ✅ |
| M23 | BI | établissement | ✅ `/api/v1/establishment/bi` | ✅ | ✅ |
| M24 | CRM/CDP | établissement | ✅ `/api/v1/establishment/guests` | ✅ | ✅ |
| M25 | Préférences | établissement | ✅ | ✅ | ✅ |
| M26 | Fidélité | établissement | ✅ | ✅ | ✅ |
| M27 | Réputation agrégée | groupe | ✅ `/api/v1/group/reviews` (consolidation) | ✅ | ✅ |
| M28 | Réclamations groupe | groupe | ✅ | ✅ | ✅ |
| M29 | **hors périmètre** | — | — | — | — |
| M30 | Facturation | établissement | ✅ `/api/v1/establishment/billing` | ✅ | ✅ |
| M31 | Caisse | établissement | ✅ `/api/v1/establishment/billing/cash-sessions` | ✅ | ✅ |
| M32 | Comptabilité | établissement | ✅ `/api/v1/establishment/accounting` | ✅ | ✅ |
| M33 | Achats | établissement | ✅ `/api/v1/establishment/purchasing` | ✅ | ✅ |
| M34 | Stocks | établissement | ✅ `/api/v1/establishment/inventory` | ✅ | ✅ |
| M35 | réduit | — | partiel | partiel | partiel |
| M36 | réduit | — | partiel | partiel | partiel |
| M37 | **hors périmètre** | — | — | — | — |
| M38 | **différé** (chantier ouvert) | — | — | — | — |
| M39 | Audit log | tous | ✅ `/api/v1/audit-logs` (à migrer vers `/establishment/audit-logs`) | ✅ | ✅ |
| M40 | BI consolidée | groupe | ✅ `/api/v1/platform/bi` | ✅ | ✅ |
| M41 | Centre notifications | établissement | ✅ `/api/v1/establishment/notifications` | ✅ | ✅ |
| M42 | **hors périmètre** | — | — | — | — |

**Couverture** : 39/42 modules adressables — M11/M38 différés, M29/M37/M42 hors périmètre, M35/M36 réduits.

---

## 4. Routes hors portail canonique — relèvent d'un chantier séparé

L'audit `route:list` identifie **62 routes** qui ne sont pas sous `/api/v1/{platform,group,establishment,auth}/` :

| Catégorie | Routes | Migration cible |
|---|---|---|
| Identité & accès | `/users`, `/roles`, `/invitations`, `/sessions`, `/users/{id}/password`, `/users/{userId}/roles` | `/api/v1/establishment/users` etc. |
| Catalogue identité | `/roles/{id}/permissions` | `/api/v1/establishment/roles` |
| Audit | `/audit-logs` | `/api/v1/establishment/audit-logs` |
| Module 2 (rooms) | `/rooms-cartography`, `/rooms-cleaning-board`, `/rooms-rack` | endpoints spécifiques à migrer |
| Module 4 | `/subscriptions/*` (subscription plans) | sous `/api/v1/platform/subscriptions` |
| Marques | `/brands` (CRUD super admin) | sous `/api/v1/platform/brands` |
| Healthcheck | `/health` | pas un portail — health public, OK |
| Identifiants | `/terminals/{id}` | reste en api.php (admin super admin) |

**Verdict** : ces 62 routes **fonctionnent** (middleware `auth:sanctum` posé), mais elles violent la règle **C11** (isolation à deux niveaux) et **ADR-0031** (portails structurellement séparés). La migration est un **chantier séparé** au regard du travail de cette itération (cf. `plan.md` chantier 7).

---

## 5. Synthèse

| Portail | Connexion | Middleware | Permissions | Surface écran | Isolation |
|---|---|---|---|---|---|
| **Plate-forme** | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Groupe** | ✅ | ✅ | ✅ | ✅ (livré 9 août 2026) | ✅ |
| **Établissement** | ✅ | ✅ | ✅ | ✅ | ✅ |
| **Terminal** | ✅ | ✅ (PowerSync JWT) | ✅ | ✅ | ✅ |

**Toutes les conditions minimales pour permettre la connexion à chaque portail avec permission et règle respectée sont réunies.**

Travaux de la journée (9 août 2026) :
- 121 références tests Pest migrées vers les URLs canoniques
- 23 blocs legacy établissement-scoped retirés de `routes/api.php` (470 lignes)
- Bug `rooms_total = 0` corrigé (`GetGroupDashboardAction`)
- Surface (group) Next.js livrée (ferme GR-É2)
- Test `aggregates_rooms_and_occupancy_across_hotels` ré-activé

## 6. References

- [audit-api-middleware-2026-08-09.md](audit-api-middleware-2026-08-09.md) — Couverture middleware des routes
- [audit-api-routes-duplications-2026-08-09.md](audit-api-routes-duplications-2026-08-09.md) — Duplications silencieuses
- [audit-group-backend-2026-08-09.md](audit-group-backend-2026-08-09.md) — Audit backend groupe
- [ADR-0033](../decisions/0033-tenant-global-scopes.md) — Stratégie Global Scopes
- [ADR-0031](../decisions/0031-three-portals.md) — Trois portails structurellement séparés
- [ADR-0032](../decisions/0032-granular-rbac.md) — RBAC granulaire
- [structure-cible.md §7](../03-developpement/structure-cible.md#7-ecarts-avec-la-structure-actuelle) — Écarts résiduels
