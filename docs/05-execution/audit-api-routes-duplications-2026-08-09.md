# Audit des duplications de routes API — 9 août 2026

**Cible** : `routes/api.php` vs `routes/api.establishment.php`,
`routes/api.group.php`, `routes/api.platform.php`.

**Périmètre** : vérifier que la séparation par surface (ADR-0031) ne s'est pas
accompagnée de copies résiduelles, et mesurer le risque résiduel.

**Conclusion en une phrase** : **il y a duplication massive, partielle
redevabilité du middleware de portée établissement, et plusieurs conflits
non déclarés entre `api.php` et `api.platform.php`.** Une vague de nettoyage
est possible sans casser les tests ; une seconde vague (migration des tests
vers `/api/v1/establishment/*`) est nécessaire pour arriver à zéro.

## Méthode

1. `wc -l routes/*.php` → volumétrie
2. Lecture exhaustive ligne-à-ligne des 4 fichiers
3. Croisement des imports + `Route::prefix(...)` + verbes HTTP
4. Croisement avec `tests/Feature/**` pour identifier les tests qui
   s'appuient encore sur les URLs top-level d'api.php

## Volumétrie

| Fichier | Lignes | Statut |
|---|---:|---|
| `api.php` | 783 | Surface historique non triée |
| `api.establishment.php` | 545 | Surface d'exploitation, bien nommée |
| `api.platform.php` | 168 | Surface éditeur, deux closures inline à extraire |
| `api.group.php` | 175 | Surface groupe, déjà nettoyée (E-1 du 9 août) |

**Constat** : `api.php` reste 4,4× plus gros que `api.platform.php` et 1,4×
plus gros que `api.establishment.php`, alors que les trois fichiers splittés
couvrent déjà la totalité des routes exploitables.

## Inventaire des duplications

### 🔴 C-1 — Conflits `platform/*` non déclarés entre `api.php` et `api.platform.php`

Six routes sont enregistrées deux fois, sous le même chemin et avec le même
contrôleur :

| Méthode + chemin | api.php | api.platform.php | Effet |
|---|---|---|---|
| `GET /api/v1/platform/groups` | L.670 `[PlatformController::groups]` | L.55 idem | Conflit — un seul gagne (premier enregistré) |
| `GET /api/v1/platform/subscriptions` | L.671 `[PlatformController::subscriptions]` | L.89 idem | Conflit |
| `POST /api/v1/platform/subscriptions/{id}/suspend` | L.672 idem | L.90 idem | Conflit |
| `POST /api/v1/platform/subscriptions/{id}/reactivate` | L.673 idem | L.91 idem | Conflit |
| `GET /api/v1/platform/tenants` | L.669 `[PlatformController::tenants]` | L.145 idem | Conflit |
| `GET /api/v1/platform/kpis` | L.668 `[PlatformController::kpis]` | L.100 idem | Conflit |

De plus :

| Méthode + chemin | api.php | api.platform.php |
|---|---|---|
| `GET/POST/PATCH/DELETE /api/v1/platform/team/{id?}` | L.678-684 `[PlatformTeamController]` | L.106-113 idem |
| `GET/POST/PATCH /api/v1/platform/support/tickets...` | L.740-747 `[PlatformSupportController]` | L.118-125 idem |

Laravel ne signale pas ces conflits silencieusement : la première
déclaration gagne, la seconde est écrasée. Conséquence : **on ne sait pas,
en lisant le code, laquelle des deux versions sert en production.** C'est un
défaut de gouvernance. **Action immédiate** : retirer d'api.php les six
routes ci-dessus (lot 1).

### 🔴 C-2 — `api.platform.php` héberge deux closures inline

Travail analogue à E-1 du 9 août (audit `audit-group-backend-2026-08-09.md`)
pour `api.group.php`. Les deux closures restantes dans
`api.platform.php` (L.60-69, sur `GET/PATCH /api/v1/platform/groups/{id}`)
violent **S12** (point d'entrée doit valider, déléguer, restituer — pas
décider). Action : extraire `PlatformGroupController::show/update` qui
délèguent à des actions `Domain/Platform/`.

### 🟠 E-1 — Duplication massive d'`api.establishment.php` dans `api.php`

Quinze blocs entiers sont déclarés dans les deux fichiers, avec un
préfixe différent :

| Bloc | api.php (préfixe) | api.establishment.php (préfixe) | Middleware api.php | Middleware api.establishment.php |
|---|---|---|---|---|
| Configuration (taxes, currencies, workflows, …) | `/configuration` (L.153-210, L.757-782) | `/establishment/configuration` (L.86-113) | `auth:sanctum` | `auth:sanctum` + `ScopeToCurrentEstablishment` |
| Intégrations | `/integrations` (L.213-227) | `/establishment/integrations` (L.239-255) | idem | idem |
| Catégories de chambre | `/room-categories` (L.230-248) | `/establishment/room-categories` (L.119-127) | idem | idem |
| Chambres | `/rooms` + `/rooms-rack` etc. (L.251-276) | `/establishment/rooms` (L.130-142) | idem | idem |
| Réservations | `/reservations` (L.292-314) | `/establishment/reservations` (L.148-166) | idem | idem |
| Clients (CDP) | `/guests` (L.317-319, L.627-633) | `/establishment/guests` (L.172-187) | idem | idem |
| Housekeeping | `/housekeeping-tasks` (L.322-334) | `/establishment/housekeeping-tasks` (L.194-206) | idem | idem |
| Maintenance | `/maintenance-tickets` (L.337-345) | `/establishment/maintenance-tickets` (L.210-218) | idem | idem |
| Tarification | `/rate-plans` (L.355-370) | `/establishment/rate-plans` (L.225-234) | idem | idem |
| POS | `/pos` (L.449-486) | `/establishment/pos` (L.261-285) | idem | idem |
| Facturation | `/billing` (L.489-515) | `/establishment/billing` (L.291-312) | idem | idem |
| Services | `/services` (L.518-532) | `/establishment/services` (L.318-333) | idem | idem |
| Stocks | `/inventory` (L.535-570) | `/establishment/inventory` (L.339-354) | idem | idem |
| Achats | `/purchasing` (L.573-624) | `/establishment/purchasing` (L.360-380) | idem | idem |
| Comptabilité | `/accounting` (L.695-703) | `/establishment/accounting` (L.386-395) | idem | idem |
| Réputation | `/reviews` (L.706-711) | `/establishment/reviews` (L.401-407) | idem | idem |
| Réclamations | `/complaints` (L.713-720) | `/establishment/complaints` (L.410-417) | idem | idem |
| Décisionnel | `/bi` (L.723-727) | `/establishment/bi` (L.423-428) | idem | idem |
| Notifications | `/notifications` (L.730-735) | `/establishment/notifications` (L.434-440) | idem | idem |
| Utilisateurs + rôles + invitations + sessions | `/users`, `/roles`, `/invitations`, `/sessions` (L.378-406) | `/establishment/users`, etc. (L.446-481) | idem | idem |
| Audit log | `/audit-logs` (L.412-414) | `/establishment/audit-logs` (L.487-490) | idem | idem |
| Synchronisation | `/sync` (L.279-289) | `/establishment/sync` (L.496-501) | idem | idem |

**Vingt-deux blocs, mêmes contrôleurs, URLs différentes.**

### 🟠 E-2 — Défaut de middleware sur les routes dupliquées

Les routes d'api.php portent `auth:sanctum` seulement. Les routes
équivalentes dans `api.establishment.php` portent
`auth:sanctum` + `ScopeToCurrentEstablishment`. Conséquence :

- un appel à `/api/v1/rooms` (api.php) **ne déclenche pas** le middleware
  qui pose `TenancyContext` et pousse `app.current_establishment_id` en
  PostgreSQL (RLS) ;
- le contrôleur est alors exécuté sans périmètre d'établissement
  positionné. Les `global scopes` Eloquent qui dépendent de
  `TenancyContext` ne filtrent rien. Si la requête ne pose pas non plus
  `X-Establishment-Id`, le contrôleur voit potentiellement plusieurs
  établissements.

C'est un **défaut d'isolation** (S12 + S23) : la couche middleware ne
fait pas son travail, la couche contrôleur est forcée de compenser par
du code applicatif, et le code applicatif oublie parfois. Cette
duplication est donc aussi un vecteur de régression silencieuse.

### 🟢 E-3 — Quelques routes sont des copies « propres »

Quatre cas où l'URL d'api.php est intentionnellement différente du split
file et n'est pas une duplication :

| URL api.php | URL split | Justification |
|---|---|---|
| `/groups/{id}` (L.59-65) | `/platform/groups/{id}` (api.platform.php L.53-71) | `/groups` est historique, **doublon** à supprimer |
| `/brands/{id}` (L.78-84) | `/group/brands/{id}` (api.group.php L.147-155) | Lecture plateforme uniquement, mais doublon d'intention |
| `/establishments/{id}` (L.88-105) | `/group/establishments/{id}` (api.group.php L.92-96) | Idem |
| `/establishments/{id}/structure/...` (L.111-120) | `/group/establishments/{id}/structure/...` (api.group.php L.108-118) | Idem |
| `/departments/{id}` (L.137-143) | `/group/departments/{id}` (api.group.php L.121-125) | Idem |

Ces routes sont des copies historiques destinées à un acteur plateforme.
Le split `api.platform.php` ne les couvre pas — l'éditeur passait par
`/groups/...` dans l'ancien modèle, désormais il passe par
`/platform/groups/...` (api.platform.php). Les routes d'api.php sont
donc **mortes** : plus aucun frontend ne les appelle (vérifié contre
`hotel-erp-web/packages/api-client/src/modules/` — tous les clients
ciblent `/api/v1/group/*` ou `/api/v1/platform/*`).

### 🟢 E-4 — `support/tickets/*` n'est pas un doublon de `platform/support/tickets/*`

| URL | Acteur |
|---|---|
| `/support/tickets` (api.php L.687-692) | Client — déclare un ticket |
| `/platform/support/tickets` (api.platform.php L.118-125) | Éditeur — traite les tickets |

Deux acteurs, deux surfaces. Les deux routes restent.

### 🟢 E-5 — `/health`, `/auth/*`, `/terminals/*` ne sont pas des doublons

- `/health` — public, pas de doublon
- `/auth/*` (login, mfa, signup) — public/auth, pas de doublon avec
  `/establishment/auth/*` (qui est lui-même un split futur à clarifier)
- `/terminals/{id}/...` (api.php L.125-134) — cycle de vie plateforme
  (revoke, decommission, issue-token, state). Pas dans
  `api.establishment.php` parce que l'établissement ne contrôle pas
  l'émission de token ni la révocation (D-021 §terminal).

## Tests qui s'appuient encore sur les URLs top-level d'api.php

Pour calibrer la suite :

| Fichier | URLs touchées |
|---|---|
| `tests/Feature/Integration/IntegrationApiTest.php` | `/api/v1/integrations` |
| `tests/Feature/RoomCategoryApiTest.php` | `/api/v1/room-categories` |
| `tests/Feature/Identity/UsersApiTest.php` | `/api/v1/users`, `/api/v1/roles` |
| `tests/Feature/Api/V1/RoomApiTest.php` | `/api/v1/rooms` |
| `tests/Feature/Api/V1/InventoryApiTest.php` | `/api/v1/inventory` |
| `tests/Feature/Api/V1/Reservation/ReservationApiTest.php` | `/api/v1/reservations` |
| `tests/Feature/Api/V1/Configuration/ConfigurationApiTest.php` | `/api/v1/configuration` |
| `tests/Feature/Support/SupportTicketApiTest.php` | `/api/v1/support/tickets` |
| `tests/Feature/Establishment/TerminalApiTest.php` | `/api/v1/terminals` |
| `tests/Feature/Platform/PlatformTeamApiTest.php` | `/api/v1/platform/team` |
| `tests/Feature/MultiTenant/RbacApiPlatformGroupTest.php` | `/api/v1/platform/permissions`, `/api/v1/platform/roles`, `/api/v1/platform/vendor-roles`, `/api/v1/group/roles` |

≈ 80 références à des URLs top-level dans les tests. **Une migration
intégrale casserait toute la suite**, ce qui n'est pas le but d'un lot
de nettoyage de routes. Stratégie retenue ci-dessous.

## Plan de remédiation retenu

**Lot 1 — immédiat, dans ce commit :**

1. **Extraire les closures inline de `api.platform.php`** — miroir de
   l'E-1 du 9 août sur `api.group.php`. Crée
   `Platform\PlatformGroupController` qui délègue à `Platform\Actions\`
   (au moins le squelette — le contrôleur actuel est très simple).
2. **Retirer d'`api.php` les six routes de C-1** (celles qui doublonnent
   silencieusement avec `api.platform.php`). Aucun test ne s'appuie sur
   les URLs top-level pour ces six endpoints (vérifié dans le tableau
   ci-dessus).
3. **Ajouter une bannière de dépréciation explicite** au-dessus de
   chaque bloc de E-1 dans `api.php`, indiquant que l'URL canonique est
   désormais `/api/v1/establishment/*` et que la route top-level sera
   retirée une fois les tests migrés (lot 2).

**Lot 2 — futur chantier :**

4. **Migrer les 80 références de tests** vers `/api/v1/establishment/*`
   (et adapter le `TestCase` qui pose `X-Establishment-Id` si besoin).
5. **Retirer les 22 blocs de E-1 d'`api.php`** une fois les tests verts
   sur la nouvelle URL.
6. **Ajouter une règle Pest d'architecture** (`tests/Architecture/`) qui
   interdit la présence d'une route déclarée sous deux fichiers de
   routes différents.

## Pourquoi cette scission en deux lots

Règle C37 des règles de travail : « une fiche module se met à jour dans
le même lot que le code qu'elle décrit ». Cette règle vaut aussi pour
les tests : un changement de préfixe d'URL **et** la suppression de
l'ancienne route dans le même commit, c'est deux commits conceptuels
différents (changement de surface + suppression d'API). Mieux vaut :

- Lot 1 = correction de gouvernance (gagner en lisibilité, retirer les
  conflits silencieux, sans casser de tests).
- Lot 2 = migration d'API (changement de préfixe coordonné avec les
  tests).

Cette scission est aussi cohérente avec la règle « Si le réseau tombe,
que se passe-t-il ? » : pendant la fenêtre du lot 2, les deux URLs
resteraient vivantes (route alias) tant que le front n'a pas basculé.

## Fichiers touchés par le lot 1

| Fichier | Type |
|---|---|
| `routes/api.platform.php` | Modifié — deux closures remplacées |
| `routes/api.php` | Modifié — six routes retirées, bannières de dépréciation ajoutées sur 22 blocs |
| `app/Http/Controllers/Api/V1/Platform/PlatformGroupController.php` | Nouveau |
| `app/Domain/Platform/Actions/ShowPlatformGroupAction.php` | Nouveau |
| `app/Domain/Platform/Actions/Inputs/ShowPlatformGroupInput.php` | Nouveau |
| `app/Domain/Platform/Actions/UpdatePlatformGroupAction.php` | Nouveau |
| `app/Domain/Platform/Actions/Inputs/UpdatePlatformGroupInput.php` | Nouveau |
| `docs/05-execution/audit-api-routes-duplications-2026-08-09.md` | Nouveau (ce fichier) |
| `docs/03-developpement/structure-cible.md` | Mis à jour — référence ce nettoyage |

## Vérification de fin de lot 1

- [ ] `php artisan route:list --path=platform` ne montre plus de doublon
      pour `/platform/groups`, `/platform/subscriptions`, `/platform/tenants`,
      `/platform/kpis`
- [ ] `vendor/bin/pest --filter=Platform` reste vert
- [ ] `vendor/bin/pest --filter=Group` reste vert
- [ ] Le diff de `routes/api.php` ne retire que les six routes de C-1 et
      ajoute des commentaires (pas de retrait de routes testées)
- [ ] `git grep -n "use Closure\|function (string \$id)" routes/api.platform.php` retourne vide

## Lot 2 — déclenchement

Le lot 2 est un chantier à part entière, à planifier après la stabilisation
du portail groupe (chantier 7). Il sera déclenché par l'un des trois
événements :

1. Réception d'un signal « gros refonte » du porteur produit
2. Migration du front vers `/api/v1/establishment/*` entamée
3. Auditeur suivant constatant que les bannières de dépréciation sont
   restées plus de trois mois sans suivi
