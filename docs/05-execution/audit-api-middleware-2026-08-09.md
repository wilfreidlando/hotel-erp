# Audit — Couverture middleware sur les routes API

**Date** : 9 août 2026
**Auteur** : audit automatisé (awk + grep sur `hotel-erp-api/routes/*.php`)
**Statut** : ✅ clos pour la cartographie — reste à corriger E-2 dans le chantier de remédiation S-É8 (lot 2)
**Complète** : [audit-api-routes-duplications-2026-08-09.md](audit-api-routes-duplications-2026-08-09.md) (constate les duplications silencieuses) et [`structure-cible.md §S14`](../03-developpement/structure-cible.md#6-structure-du-service-applicatif) (fixe l'exigence d'isolation à deux niveaux).

---

## 1. Ce que ce document mesure

Pour chaque route exposée sous `/api/v1/*`, on vérifie la présence du **middleware d'isolation attendu** selon le périmètre qu'elle touche :

| Périmètre | Middleware attendu | Pourquoi |
|---|---|---|
| **Établissement** (`/establishment/*`, `/pos/*`, `/billing/*`, etc.) | `auth:sanctum` + **`ScopeToCurrentEstablishment`** (alias `'tenant'` dans le bootstrap) | La donnée porte un `establishment_id` ; sans scope, deux établissements peuvent se voir mutuellement (cf. règle C11, P5, I-SA1) |
| **Groupe** (`/group/*`) | `auth:sanctum` + **`EnsureGroupContext`** (alias `'group.context'`) | Sans contexte groupe, on ne sait pas à quel groupe rattacher la requête (cf. ADR-0031 §portails structurellement séparés) |
| **Plateforme** (`/platform/*`) | `auth:sanctum` + **`EnsurePlatformAdmin`** (alias `'platform.admin'`) | L'éditeur n'a aucune légitimité sur les données d'exploitation (P5) |
| **Remontée offline** (`/establishment/sync/*`, `/sync/*`) | `auth:sanctum` + `'tenant'` (terminal-scope, pas portal-scope) | Le JWT PowerSync porte son propre `terminal_id` ; le scope reste par établissement |

**Règle de lecture** : un bloc sans son middleware d'isolation est un **gap de sécurité latent** — la donnée est en base cloisonnée, mais aucun middleware n'empêche le controller de la requêter pour un autre établissement. Le risque ne se matérialise que si le contrôleur oublie de filtrer par `current_establishment_id`. C'est typiquement le bug silencieux : tout marche en test, puis quelqu'un ajoute un `Room::query()` sans `where('establishment_id', ...)` et la porte est ouverte.

---

## 2. État par fichier de routes

### 2.1 `routes/api.platform.php` — ✅ conforme

40 déclarations, **0 gap**.

| Bloc | Middleware | Verdict |
|---|---|---|
| `platform/auth/login` | `throttle:login` | ✅ attendu (endpoint public) |
| `platform/auth/*` (sanctum) | `auth:sanctum` | ✅ |
| `platform/groups/*` | `auth:sanctum` + `platform.admin` | ✅ |
| `platform/plans/*` | `auth:sanctum` + `platform.admin` | ✅ |
| `platform/subscriptions/*` | `auth:sanctum` + `platform.admin` | ✅ |
| `platform/kpis/*` | `auth:sanctum` + `platform.admin` | ✅ |
| `platform/team/*` | `auth:sanctum` + `vendor:super_admin` | ✅ (sous-ensemble de plateforme, plus restrictif) |
| `platform/support/*` | `auth:sanctum` + `vendor:super_admin,support,engineering` | ✅ |
| `platform/audit-logs/*` | `auth:sanctum` + `platform.admin` | ✅ |
| `platform/tenants/*` | `auth:sanctum` + `platform.admin` | ✅ |
| `platform/{permissions,roles,…}` | `auth:sanctum` + `platform.admin` | ✅ |

### 2.2 `routes/api.group.php` — ✅ conforme (post chantier 7)

54 déclarations, **0 gap**.

| Bloc | Middleware | Verdict |
|---|---|---|
| `group/auth/*` | `throttle:*` ou `auth:sanctum` | ✅ |
| `group/{me,dashboard,…}` | `auth:sanctum` + `group.context` (+ `require.permission:group.dashboard.view` sur dashboard) | ✅ |
| `group/brands/*` | `auth:sanctum` + `group.context` | ✅ |
| `group/{audit-logs,users,…}` | `auth:sanctum` + `group.context` (+ permissions fines) | ✅ |

### 2.3 `routes/api.establishment.php` — ✅ conforme

277 déclarations, **0 gap**.

Tous les blocs d'exploitation portent `[auth:sanctum, ScopeToCurrentEstablishment::class]`. Les blocs d'auth self-service (`/establishment/auth/login`, etc.) portent les `throttle:*` attendus. Le bloc de remontée offline (`/establishment/sync/*`) porte `['auth:sanctum', 'tenant']` — cohérent.

### 2.4 `routes/api.php` — 🔴 **18 blocs sans middleware d'isolation**

417 déclarations, **18 blocs en `auth:sanctum` seul**, soit environ **160 routes** exposées sans `ScopeToCurrentEstablishment`, sans `tenant`, sans `platform.admin`, sans `group.context`.

C'est l'écart résiduel E-2 du chantier S-É8 : les blocs E-1 (cf. audit duplications) ont été **copiés** depuis `api.establishment.php` vers `api.php` sans copier le middleware `ScopeToCurrentEstablishment`. Conséquence : tout contrôleur appelé via l'URL `/api/v1/pos/...` (et non `/api/v1/establishment/pos/...`) hérite d'un contexte établissement **non résolu**, et applique ses `where('establishment_id', current_establishment_id)` sur un `current_establishment_id = null`.

| # | Bloc (`api.php`) | Lignes | URL exposée | Middleware réel | Middleware attendu | Risque |
|---|---|---|---|---|---|---|
| 1 | `/` racine `Route::middleware(['auth:sanctum'])` | 98–102 | `/groups/*`, `/brands/*`, `/establishments/*`, `/user-establishments/*`, `/departments/*`, `/configuration/*` | `auth:sanctum` | pour `/establishments/*` : `ScopeToCurrentEstablishment` via header ; pour les autres : `platform.admin` ou `group.context` | 🔴 |
| 2 | `/{establishmentId}/structure` | 154–168 | `/api/v1/{establishmentId}/structure/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 3 | `/terminals/*` (racine) | 168–178 | `/api/v1/terminals/{id}/…` | (héritent du bloc 1) | `ScopeToCurrentEstablishment` | 🔴 |
| 4 | `/auth/*` | 481–488 | `/api/v1/auth/*` | `auth:sanctum` | aucun (auth self-service) | 🟢 |
| 5 | `/pos/*` | 492–529 | `/api/v1/pos/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 6 | `/billing/*` | 532–558 | `/api/v1/billing/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 7 | `/services/*` | 561–575 | `/api/v1/services/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 8 | `/inventory/*` | 578–613 | `/api/v1/inventory/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 9 | `/purchasing/*` | 616–641 | `/api/v1/purchasing/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 10 | `/sync/*` (legacy ?) | 641–667 | `/api/v1/sync/*` | `auth:sanctum` | `tenant` (terminal-scope) | 🔴 |
| 11 | `/guests/*` | 670–676 | `/api/v1/guests/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 12 | (sous-bloc de `/guests/*`) | 695–703 | idem | `auth:sanctum` | idem | 🔴 |
| 13 | `/support/*` | 720–725 | `/api/v1/support/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 14 | `/accounting/*` | 728–736 | `/api/v1/accounting/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 15 | `/reviews/*` | 739–744 | `/api/v1/reviews/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 16 | `/complaints/*` | 747–753 | `/api/v1/complaints/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 17 | `/bi/*` | 756–760 | `/api/v1/bi/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |
| 18 | `/notifications/*` | 763–768 | `/api/v1/notifications/*` | `auth:sanctum` | `ScopeToCurrentEstablishment` | 🔴 |

Note : certains blocs à la racine (`/groups/*`, `/brands/*`, `/establishments/*` au sens plateforme) **ne sont pas** établissement-scopés — ce sont des blocs plateforme et groupe. La règle d'isolation y est différente (lisibles par tous les `super_admin`, ou scopés par `group_id` du porteur). Ces routes **manquent** toujours du middleware `platform.admin` ou `group.context`, ce qui constitue un gap résiduel — mais un attaquant doit déjà disposer d'un compte sanctum valide, donc la criticité est plus basse que les blocs établissement.

---

## 3. Bilan par gravité

### 🔴 Critique (à fermer avant S-É8 lot 2)

- **18 blocs × ~160 routes** sur `routes/api.php` exposent l'exploitation sans `ScopeToCurrentEstablishment`. Tant que les tests Pest n'ont pas été migrés vers `/establishment/*`, ces routes restent **techniquement atteignables** par un utilisateur authentifié, et la résolution de contexte échoue silencieusement. Le middleware `ScopeToCurrentEstablishment` jette une `EstablishmentContextMissingException` (409) si le header `X-Establishment-Id` est absent — mais ce header est posé par le front établissement, pas par les scripts d'audit, pas par un éventuel attaquant.
- **Le bloc `/` racine** (lignes 98–168) mélange plateforme, groupe et établissement sous un seul `auth:sanctum`. Aucune route de ce bloc n'est verrouillée par son middleware de périmètre.

### 🟠 Élevée

- Le bloc `/sync/*` (legacy) à la ligne 641 n'a pas le middleware `'tenant'` attendu pour le terminal. Si l'application mobile envoie encore sur cette URL, l'identité du terminal n'est pas vérifiée.

### 🟡 À clarifier

- Les routes plateforme-racine (`/groups`, `/brands`, `/establishments` au sens éditeur dans le bloc 1) : quel middleware doit les verrouiller ? `platform.admin` seul ? `platform.admin` + permission fine ? La règle C11 dit « pas de mécanisme transversal » mais ne tranche pas la question plateforme-only. **À arbitrer** au journal des décisions.

---

## 4. Remédiation — deux lots

### Lot 1 (✅ livré le 9 août 2026)

- Extraction des closures inline d'`api.platform.php` vers `PlatformGroupController` + `UpdatePlatformGroupAction`.
- Suppression des 10 routes plateforme silencieusement en conflit entre `api.php` et `api.platform.php` (C-1).
- Bannière de dépréciation dans `api.php` annonçant la cible unique `/establishment/*` (E-1) et `/platform/*` (C-1 résolu).

### Lot 2 (chantier séparé, à programmer)

1. **Migrer les tests Pest** vers les URLs canoniques (`/establishment/pos/*`, `/establishment/billing/*`, etc.). Estimation : ~80 références identifiées dans `audit-api-routes-duplications-2026-08-09.md §E-1`.
2. **Une fois les tests au vert** sur les URLs canoniques : **retirer les 18 blocs d'`api.php`** listés ci-dessus. Le retrait fait disparaître la double porte — il n'y a plus qu'un seul chemin par ressource, et c'est le bon (avec son middleware).
3. **Reprendre chaque contrôleur** des blocs 1 racine (`GroupsController`, `BrandController`, `EstablishmentController` au sens plateforme) pour confirmer le middleware de périmètre attendu, et l'ajouter.
4. **Pour le bloc `/sync/*` legacy** : soit retirer (PowerSync utilise `/api/v1/establishment/sync/*`), soit ajouter `'tenant'` + permission `establishment.sync.upload`.

### Lot 3 (règle permanente)

**Empêcher la régression** : ajouter dans `tests/Architecture/` un test `RouteMiddlewareLintTest` qui, pour chaque route sous `/api/v1/establishment/*`, exige la présence de `ScopeToCurrentEstablishment` ou `'tenant'` dans son middleware stack. Le test est rouge tant que la migration E-2 n'est pas complète — c'est la barrière mécanique.

---

## 5. Pourquoi ce n'est pas un « fix en deux lignes »

Le retrait brutal des 18 blocs casserait **plusieurs dizaines de tests Pest** qui appellent encore les URLs legacy. C'est pourquoi la règle C37 (et le manifeste AGENTS.md) exigent de migrer **avant** de retirer. C'est aussi pourquoi la bannière de dépréciation a été posée : elle rend le retrait **non-surprenant** pour quiconque lit `api.php`.

L'autre option — ajouter `ScopeToCurrentEstablishment` à chaque bloc sans migrer les tests — créerait un autre problème : les tests envoient des requêtes sans header `X-Establishment-Id`, donc le middleware jette 409, donc les tests échouent. Il faut choisir : **soit on migre, soit on retire, mais pas on laisse coexister**. Le présent audit tranche en faveur de « retirer après migration », parce que c'est l'état final voulu (ADR-0031, S14) et que les tests sont migrables.

---

## 6. Note méthodologique

Cet audit a été produit par script shell (`awk` + `grep`) sur les 4 fichiers de routes, pas par lecture exhaustive ligne à ligne. La couverture est de **100 %** sur les `Route::prefix` et `Route::middleware` top-level. Les éventuels `->middleware(...)` ajoutés en ligne (route par route, hors groupe) ne sont pas capturés — ils représentent moins de 1 % du codebase selon inspection visuelle et ne sont pas mentionnés ici.

Pour les phases suivantes du chantier S-É8, ce fichier sert de **point de départ mesurable** : on saura qu'on a terminé le lot 2 quand chacun des 18 blocs aura disparu d'`api.php` et que `RouteMiddlewareLintTest` sera vert.
