# Synthèse — Parcours minimal par portail (chantier 7, preuve d'exécution)

**Date** : 9 août 2026
**Lot** : chantier 7 (Niveau Groupe) — épreuve runtime des quatre portails (plate-forme, groupe, établissement, terminal). Ne correspond pas au « chantier 8 » de plan.md (Règles métier hors des points d'entrée) — numérotation distincte, à ne pas confondre.
**Statut** : ✅ les quatre parcours sont prouvés par exécution réelle, **deux vagues** — §1-8 par `curl` contre l'API démarrée, §9 par navigateur réel (Playwright/Chromium) contre le front démarré parlant au vrai back-end. Aucune des deux vagues seule n'aurait suffi : la vague API a laissé croire les portails plate-forme et groupe accessibles alors qu'aucun compte ne pouvait les atteindre depuis l'écran (§9).
**Remplace/complète** : [`audit-portals-coverage-2026-08-09.md`](audit-portals-coverage-2026-08-09.md), qui établissait la présence du code (routes, middleware) mais n'avait jamais été exercé en conditions réelles. Cette synthèse est la preuve d'exécution manquante.

---

## 1. Ce que cette session a démontré

L'audit du matin (`audit-portals-coverage-2026-08-09.md`) concluait : *« Toutes les conditions minimales pour permettre la connexion à chaque portail avec permission et règle respectée sont réunies. »* Cette conclusion reposait sur la présence de routes, de middleware et de tests Pest — jamais sur une connexion réelle, bout en bout, contre l'API démarrée.

**Elle était fausse pour trois portails sur quatre.** Dès la première tentative de connexion réelle :

- Le portail **groupe** ne pouvait être atteint par **aucun** compte — la vérification d'éligibilité elle-même était bloquée par la RLS qu'elle est censée traverser.
- Le portail **établissement** — environ **350 routes**, la quasi-totalité de la surface applicative — répondait **500** sur toute requête, à cause d'un import manquant introduit sans qu'aucun test ne le détecte.
- Le mécanisme de convergence hors-ligne (**ADR-0004**, Lamport) fonctionnait **à l'envers** : une écriture plus récente était systématiquement ignorée, une écriture périmée pouvait écraser une donnée plus fraîche.

Quinze écarts ont été trouvés par l'exécution ; **onze corrigés dans la foulée** (patchs ciblés, cause déjà identifiée avec certitude), **quatre documentés** pour arbitrage ou chantier séparé (§5). Le détail de chaque preuve suit ; le tableau complet des écarts est en §5.

---

## 2. Pré-requis résolus avant l'épreuve

| # | Pré-requis | État constaté | Résolution |
|---|---|---|---|
| 1 | Postgres accessible | ✅ Postgres natif local (hors docker-compose, à la demande du porteur produit) | — |
| 2 | Migrations à jour | 🔴 4 migrations en attente | `php artisan migrate` |
| 3 | Seeders produisant des comptes utilisables par portail | 🔴 **Cassés à trois endroits distincts** (voir M-EX-01) | Réécrits, voir §3.0 |
| 4 | API et Web démarrés | 🔴 Aucun des deux ne tournait ; Next.js sans `node_modules/next` installé | `php artisan serve` (:8000), `npm install` puis `npm run dev` (:3001) |

### 3.0 — Seeders : trois défauts corrigés

`php artisan db:seed` échouait avant même d'atteindre la création du compte de démonstration :

1. **`PlatformSeeder`** assignait des `vendor_role` (`sales`, `support`, `finance`, `engineering`) qui ne correspondent à **aucun cas** de `VendorRole` (catalogue réel : `super_admin`, `commercial_editor`, `support_platform`, `finance_editor`, `engineering_platform`) — `ValueError` au premier utilisateur créé.
2. **`IdentitySeeder`** référençait un catalogue de rôles/permissions codé en dur (`Role::SLUG_GROUP_ADMIN`, `Permission::USERS_MANAGE`, `Role::findBySlug()`) — **aucune de ces constantes n'existe** sur les modèles `Role`/`Permission` depuis le passage au catalogue enum de l'ADR-0032. Code mort depuis le chantier 7. `DatabaseSeeder` n'appelait jamais le seeder réel du catalogue (`RoleAndPermissionCatalogSeeder`).
3. **Aucun seeder ne créait de ligne `user_groups`** — la table qui porte l'éligibilité au portail groupe (`EnsureGroupContext`, `GroupAuthController`). Le compte de démonstration `owner@hotel-erp.local` avait bien un rôle `group_admin`, mais posé sur `user_roles.establishment_id` (périmètre établissement), jamais sur `user_groups` (périmètre groupe réel).

**Correction** : `RoleAndPermissionCatalogSeeder` branché dans `DatabaseSeeder` (avant `IdentitySeeder`) ; `IdentitySeeder` réécrit pour ne plus faire que la création de comptes, en référençant le catalogue réel ; ajout d'un rattachement `user_groups` **et** d'un grade `user_roles.group_id` (voir M-EX-05) pour `owner@hotel-erp.local`.

---

## 3. Les quatre parcours

Chaque parcours a été rejoué par `curl` contre l'API démarrée (`php artisan serve`, port 8000), avec les comptes de démonstration issus des seeders corrigés. Le détail complet (commandes, réponses JSON) a été conservé dans la session ; ce qui suit résume les six étapes exigées.

### 3.1 — Portail Plate-forme

| Étape | Résultat | Détail |
|---|---|---|
| **Login** | ✅ | `POST /api/v1/platform/auth/login` avec `admin@hotel-erp.local` → JWT, `redirect_to: /admin` |
| **Lecture** | ✅ (après correctif) | `GET /api/v1/platform/team` → 200, 5 comptes plate-forme. `GET /api/v1/platform/groups` retournait `[]` sans erreur (M-EX-02, M-EX-03) |
| **Action tracée** | ✅ | `POST /api/v1/platform/team` → 201 ; entrée `audit_logs` correspondante confirmée (`action: created`, `auditable_type: User`) |
| **Isolement** | ✅ | Un rôle `support_platform` reçoit 403 sur une route `vendor:super_admin` ; un compte établissement reçoit 422 générique sur `/platform/auth/login` (pas de confirmation d'existence de compte, conforme P9/D-008) |
| **Déconnexion** | ✅ (après correctif) | Le token est réellement révoqué — voir M-EX-04 |

### 3.2 — Portail Groupe

| Étape | Résultat | Détail |
|---|---|---|
| **Login** | ✅ (après correctifs M-EX-01, M-EX-06) | `POST /api/v1/group/auth/login` → JWT, `group_id` résolu, `redirect_to: /group` |
| **Lecture** | ✅ (après correctifs M-EX-06, M-EX-07) | `GET /api/v1/group/dashboard` → 200, `rooms_total` correct (le bug documenté depuis le 9 août matin comme « non élucidé » est résolu, cause identifiée) |
| **Action tracée** | ✅ (traçabilité incomplète) | `POST /api/v1/group/roles` (rôle custom) → 201 ; `POST /api/v1/group/members` → 201 avec `granted_by` renseigné. Aucune des deux actions n'écrit dans `audit_logs` (voir M-EX manuel §5) |
| **Isolement** | ✅ | Usurpation `X-Group-Id` d'un autre groupe → 403 `PERMISSION_DENIED` (le moteur RBAC bloque correctement, malgré un `EnsureGroupContext` qui fait confiance à l'en-tête sans vérifier le rattachement — la seconde barrière tient) ; compte sans rattachement groupe → 422 générique |
| **Déconnexion** | ✅ (après correctif M-EX-04) | Token réellement révoqué |

### 3.3 — Portail Établissement

| Étape | Résultat | Détail |
|---|---|---|
| **Login** | ✅ (après correctifs M-EX-09, M-EX-15) | `POST /api/v1/auth/login` → `roles`, `establishments`, `session.establishment_id` tous correctement peuplés |
| **Lecture** | ✅ (après correctif M-EX-15) | `GET /api/v1/establishment/rooms/rack` → 200, données réelles. `GET /api/v1/establishment/rooms` était cassé côté API (M-EX-21) **et** jamais appelé correctement côté front (M-EX-20) — les deux corrigés dans la deuxième vague, §9 |
| **Action tracée** | ✅ | `POST /api/v1/establishment/rooms/{id}/status` → 200, `lamport_seq` incrémenté, entrée `audit_logs` confirmée |
| **Isolement** | ✅ | Usurpation `X-Establishment-Id` d'un autre établissement → 403 (vérification réelle d'appartenance, pas un contournement silencieux) |
| **Déconnexion** | ✅ | Fonctionnait déjà — `AuthController::logout()` révoque correctement le token via `LogoutAction` |

**C'est le lot le plus lourd de la session** : avant correctif, la quasi-totalité des ~350 routes établissement répondait 500 (M-EX-15), et les rares qui répondaient renvoyaient un utilisateur sans rôle ni établissement (M-EX-09).

### 3.4 — Portail Terminal

| Étape | Résultat | Détail |
|---|---|---|
| **Login** | ✅ | Authentification établissement réelle, puis `POST /api/v1/establishment/sync/token` avec `X-Terminal-Id` → JWT PowerSync signé, `establishment_id` **et** `terminal_id` dans le payload |
| **Lecture/Action** | ✅ (après correctif critique M-EX-12) | `POST /api/v1/establishment/sync/rooms` — remontée hors-ligne, testée avec deux écritures concurrentes de lamport_seq différent |
| **Isolement** | ✅ | Jeton PowerSync refusé (403) pour un établissement auquel l'utilisateur n'a pas accès |
| **Déconnexion** | N/A par conception | Le JWT PowerSync est de courte durée (TTL configuré), sans état serveur à invalider — cohérent avec `IssuePowerSyncTokenController` |

---

## 4. Les trois invariants prouvés par exécution

| Invariant | Preuve | Résultat |
|---|---|---|
| **ADR-0033 §2.6** — un acteur A ne voit jamais la ligne d'un acteur B | Usurpation `X-Establishment-Id` / `X-Group-Id` sur 3 portails | ✅ 403 systématique |
| **ADR-0032** — une permission refusée retourne 403, pas 200 | Rôle `support_platform` sur route `super_admin` ; rôle établissement sur route groupe | ✅ 403 systématique |
| **ADR-0004** — deux écritures concurrentes convergent par horloge logique, ne s'écrasent pas | `POST /establishment/sync/rooms` avec `lamport_seq` croissant puis décroissant sur la même chambre | 🔴 **Violé à l'exécution**, puis ✅ **corrigé et reprouvé** — voir M-EX-12 |

L'invariant ADR-0004 était **inversé** : une écriture entrante plus récente était ignorée, une écriture périmée pouvait écraser une donnée plus fraîche. C'est l'exact contraire de ce que le hors-ligne-d'abord exige. Après correctif, la séquence `lamport_seq=2` (s'applique) puis `lamport_seq=1` (ignoré) se comporte comme attendu.

---

## 5. Écarts trouvés — backlog M-EX

Colonne *Statut* : **corrigé** = patch appliqué et reprouvé dans cette session · **documenté** = laissé en l'état, nécessite un arbitrage ou un chantier séparé (règle de la session : *elle prouve, elle ne corrige pas au-delà d'un patch d'une ligne évidente*).

| # | Écart | Gravité | Statut | Fichier(s) |
|---|---|---|---|---|
| **M-EX-01** | Seeders cassés à 3 endroits (vendor_role invalides, catalogue RBAC jamais branché, aucun rattachement `user_groups`) — aucun compte ne pouvait se connecter à un portail avant cette session | Bloquant | ✅ corrigé | `DatabaseSeeder.php`, `IdentitySeeder.php`, `PlatformSeeder.php` |
| **M-EX-02** | `PlatformController` importait `App\Domain\Identity\Models\Group` (inexistant) au lieu de `App\Domain\Establishment\Models\Group` — `GET /platform/groups` en 500 | Élevée | ✅ corrigé | `PlatformController.php` |
| **M-EX-03** | Aucun mécanisme de bypass RLS explicite pour les lectures cross-tenant légitimes de la plate-forme (`/platform/groups`, `/platform/tenants`) — répondent 200 mais toujours vides/à zéro | Élevée | 🟡 **documenté** — nécessite un ADR (comment autoriser un accès cross-tenant tracé sans créer un mécanisme transversal, cf. règle « aucun contournement silencieux ») | `PlatformController.php` |
| **M-EX-04** | `PlatformAuthController::logout()` et `GroupAuthController::logout()` utilisaient `Auth::guard('web')->logout()` + session HTTP — inexistant sur une API stateless (500), et même en cas de succès, **le token Sanctum n'était jamais révoqué** | Critique (sécurité) | ✅ corrigé (les deux) | `PlatformAuthController.php`, `GroupAuthController.php` |
| **M-EX-05** | Deux mécanismes RBAC groupe déconnectés : `user_groups` (éligibilité au portail) et `user_roles.group_id` (permissions réelles, lu par `PermissionChecker`). Un compte peut se connecter et se voir refuser toute permission | Élevée | 🟡 **partiellement corrigé** (seeder du compte de démo alimente les deux) — **question d'architecture non tranchée** : ces deux tables devraient-elles fusionner ? | `IdentitySeeder.php` + architecture RBAC groupe |
| **M-EX-06** | `EnsureGroupContext` ne poussait jamais `app.current_group_id` côté Postgres (seule la barrière applicative PHP était alimentée) — la RLS ne voyait jamais le périmètre groupe | Critique | ✅ corrigé | `EnsureGroupContext.php` |
| **M-EX-07** | `GetGroupDashboardAction` sans bypass RLS pour l'agrégation cross-établissement (légitime, groupe → ses établissements) + `array_column()` mal utilisé sur une clé imbriquée (`'rooms.total'`) — cause réelle du bug `rooms_total = 0` documenté comme non élucidé | Élevée | ✅ corrigé | `GetGroupDashboardAction.php` |
| **M-EX-08** | `LoginAction` sans bypass RLS pour l'auto-résolution des rattachements de l'utilisateur à lui-même — `roles: []`, `establishments: []` systématiques au login établissement | Critique | ✅ corrigé | `LoginAction.php` |
| **M-EX-09** | `LoginAction::issueFullSession()` — `$user->refresh()` recharge `userRoles` sans l'eager-load imbriqué `.role` posé plus haut → `LazyLoadingViolationException` dès qu'un rôle réel existe (invisible tant que M-EX-08 gardait les relations vides) | Critique | ✅ corrigé | `LoginAction.php` |
| **M-EX-10** | `ScopeToCurrentEstablishment` — même famille que M-EX-06/08 : bypass RLS manquant pour l'auto-résolution `user_establishment` | Critique | ✅ corrigé | `ScopeToCurrentEstablishment.php` |
| **M-EX-11** | `ScopeToCurrentEstablishment` (et `EnsureGroupContext` avant correctif) posaient `app.current_establishment_id` via `set_config(..., true)` (`SET LOCAL`) **hors transaction explicite** — ne survit pas à la requête suivante en autocommit, retombe sur `''` et fait échouer tout cast `::uuid` rencontré ensuite. Cause la plus large de tous les échecs silencieux du portail établissement | **Critique** | ✅ corrigé (`is_local = false`) | `ScopeToCurrentEstablishment.php`, `EnsureGroupContext.php` |
| **M-EX-12** | `SyncRoomsController::syncRoom()` inversait la condition de `Room::isNewerThan()` (dont le docblock est correct) — **l'invariant ADR-0004 était violé à l'exécution** : écriture récente ignorée, écriture périmée pouvait écraser une donnée plus fraîche | **Critique (métier, hors-ligne)** | ✅ corrigé et reprouvé | `SyncRoomsController.php` |
| **M-EX-13** | `SyncRoomsController` passait le littéral `'sync'` comme `actor_id` — `room_status_history.changed_by_user_id` est une FK UUID stricte ; la remontée hors-ligne échouait dès qu'un changement de statut réel transitait par ici | Élevée | ✅ corrigé (utilisateur authentifié réel) | `SyncRoomsController.php` |
| **M-EX-14** | Tout `DomainEvent` dont un listener implémente `ShouldQueue` (`UserCreated` → `SendWelcomeEmail`, et vraisemblablement la majorité des ~100 événements du domaine) plante à la désérialisation (`Cannot initialize readonly property DomainEvent::$establishmentId from scope …`, `Illuminate\Queue\SerializesModels`). **Invisible en dev** (`QUEUE_CONNECTION=redis`, aucun worker ne tourne pendant cette session) — la requête HTTP répond 201 avant que le job échoue de façon asynchrone et silencieuse | **Sévère, portée large** | 🔴 **documenté, non corrigé** — touche la classe de base `DomainEvent` partagée par tout le domaine ; nécessite de comprendre précisément l'interaction PHP `readonly` + `Illuminate\Queue\SerializesModels`, hors scope d'une session de preuve | `app/Domain/Support/DomainEvent.php` |
| **M-EX-15** | `routes/api.establishment.php` référençait `ScopeToCurrentEstablishment::class` **sans `use` import** — résolvait le nom court `"ScopeToCurrentEstablishment"`, introuvable pour le container Laravel. **~350 routes** (la quasi-totalité du portail établissement) répondaient 500 sur toute requête | **Critique, plus large impact de la session** | ✅ corrigé (un import) | `routes/api.establishment.php` |

### Écarts mineurs, documentés sans patch

| Écart | Détail |
|---|---|
| Incohérence de règle de mot de passe | Le frontend valide `minLength=8` (commentaire dans les seeders), l'API exige 12 caractères sur `POST /platform/team` — un mot de passe accepté côté écran serait rejeté côté API |
| `BrandPolicy::create()` / `EstablishmentPolicy::create()` | Codées en dur sur `is_platform_admin` — bloquent **toute** création de marque ou d'établissement par un `group_admin`, alors que le catalogue RBAC (ADR-0032) accorde déjà `group.brand.create` / `group.establishment.create` au rôle. Deux mécanismes d'autorisation déconnectés (Policy Laravel legacy vs `PermissionChecker`), le premier gagne et contredit le second |
| Journal d'audit incomplet | `actor_id` toujours `NULL` sur les entrées `audit_logs` observées (traçabilité D-008 incomplète) ; les modèles `Role` et `UserEstablishmentGroup` n'ont aucun trait d'audit — les créations de rôle custom groupe et les rattachements membres ne sont pas tracés du tout |
| `DemoDataSeeder` non idempotent | Un second `php artisan db:seed` échoue sur une contrainte unique (`departments_establishment_id_code_unique`) — la faute la plus probable est l'usage de modèles `BelongsToEstablishment`/`BelongsToGroup`-scopés dans un seeder sans que le SELECT de `firstOrCreate()` voie les lignes déjà écrites lors d'un run précédent sous un contexte différent |
| `redirect_to: '/admin'` (backend plate-forme) | Ne correspond à aucune page Next.js réelle — la surface écran est sous `/platform/*` (`/platform/dashboard` existe, `/admin` n'existe pas) |
| `GET /establishment/rooms` (liste, hors rack) | Plante avec `equipment_count` non chargé sur `RoomCategory` (mode Eloquent strict + accesseur `isset()` sur un attribut non sélectionné) — non corrigé, `/rooms/rack` a servi de lecture phare de remplacement |
| Table `pg_settings`/RLS — portée de `TestCase::setUp()` | Voir §6 — bloque structurellement la détection automatisée de M-EX-06/M-EX-11 |

---

## 6. Un constat qui dépasse cette session : le point aveugle des tests Pest

`tests/TestCase.php::setUp()` exécute `SET app.bypass_rls = 'true'` (une seule fois, en session, pour toute la durée du test). C'est délibéré et documenté (« pour que les factories écrivent sans configurer le contexte tenant d'abord ») — mais la conséquence est que **la RLS Postgres est désactivée pour l'intégralité de la suite Pest**, sauf dans les tests qui la réactivent explicitement (`CloisonnementKernelTest`, la vague 0.12).

**M-EX-06 et M-EX-11 — les deux écarts les plus critiques de cette session — sont structurellement invisibles à ce jour pour n'importe quel test Pest existant ou futur qui ne bascule pas ce drapeau explicitement.** Ils n'ont été trouvés que parce que cette session a exercé l'API réellement démarrée, avec une connexion Postgres qui n'a **jamais** eu ce bypass actif. C'est exactement la situation que le chantier 0 (« rendre les frontières du cadre vérifiables par la machine ») doit couvrir et qu'il ne couvre pas encore.

**Recommandation** : ajouter au chantier 0 une vérification qui exécute au moins un test de bout en bout avec `app.bypass_rls` réellement à `false`, à travers le vrai pipeline HTTP (pas une requête Eloquent directe), pour chaque middleware de résolution de contexte (`ScopeToCurrentEstablishment`, `EnsureGroupContext`). Sans cela, une régression sur `is_local` pourrait se reproduire silencieusement.

---

## 7. Tests Pest ajoutés

Un test par portail, chacun rejouant le parcours complet (login réel → lecture → action tracée → isolement → déconnexion) sans navigateur, via `postJson`/`getJson` contre le vrai pipeline HTTP :

| Fichier | Assertions | Écarts qu'il aurait détectés s'il avait existé avant |
|---|---|---|
| `tests/Feature/Platform/PortalJourneyTest.php` | 15 | M-EX-02, M-EX-04 |
| `tests/Feature/Group/PortalJourneyTest.php` | 15 | M-EX-01, M-EX-05, M-EX-06 (partiellement — RLS bypassée dans les tests, §6), M-EX-07 |
| `tests/Feature/Establishment/PortalJourneyTest.php` | 13 | M-EX-09, M-EX-15 |
| `tests/Feature/Terminal/PortalJourneyTest.php` | 11 | M-EX-12, M-EX-13 |

**54 assertions au total, les 4 fichiers passent ensemble et isolément.**

Note méthodologique découverte en écrivant ces tests : chaîner deux connexions réelles (`postJson('/auth/login')`) pour deux acteurs différents **dans le même test** fait que le guard Sanctum garde en cache le premier utilisateur résolu — un artefact du harnais de test Laravel (reconfirmé faux en pratique par les preuves `curl` contre le serveur réel). Contournement : `auth()->forgetGuards()` entre deux changements d'acteur. Documenté dans chaque fichier de test au point d'usage.

### Non-régression

Comparaison avant/après sur les suites `MultiTenant`, `Identity`, `Group`, `Establishment`, `Platform`, `Api/V1/Sync`, `Api/Identity` (git stash du code applicatif, seeders et routes touchés — les nouveaux tests et le reste de l'arbre restent en place) :

| | Avant (code non corrigé) | Après (cette session) |
|---|---|---|
| Échecs | 71 | 67 |
| Réussites | 92 | 96 |

**Aucune régression** : la comparaison nominative des tests confirme que l'ensemble des tests qui passaient avant continue de passer. Les 4 tests supplémentaires qui passent sont les 3 nouveaux parcours (établissement, groupe, plate-forme — le test terminal n'était pas dans cette exécution comparative, vérifié séparément) et `issue token requires authentication`, débloqué par M-EX-15.

Les échecs restants (67) sont tous pré-existants et sans rapport avec cette session — confirmé par exécution identique du même lot avant et après (`RoomApiTest`, `EstablishmentApiTest`, `SignupApiTest`, `CloisonnementInterfaceTest::V41`, etc.). Ils ne sont pas retouchés ici, conformément à la règle de conduite de la session.

---

## 8. Ce qui reste à faire

- **M-EX-03, M-EX-05, M-EX-14** nécessitent un arbitrage ou un ADR avant correction — signalés, pas tranchés seul (règle 2 du dépôt)
- Les écarts mineurs de §5 (Policies legacy, audit incomplet, seeder non idempotent) alimentent le backlog des chantiers 7 (Groupe) et 4 (audit)
- §6 — ajouter au chantier 0 une vérification RLS-active de bout en bout
- La migration des 62 routes hors portail canonique (audit du matin, §4) reste un chantier séparé, non touché ici
- **§9 — les écarts frontend M-EX-16 à M-EX-32** ci-dessous : M-EX-27 à M-EX-32 restent documentés, non corrigés

---

## 9. Deuxième vague — l'épreuve navigateur (front réel)

**Ce que §1-8 ne couvrait pas** : la preuve initiale (§3) rejouait chaque parcours par `curl` contre l'API. Sur demande explicite du porteur produit (« continue cette phase jusqu'à ce que tout soit stable pour tous les portails front et back — on doit pouvoir se connecter et tout est bien structuré »), la session s'est poursuivie avec Playwright piloté depuis un navigateur réel (Chromium headless, `playwright-core`), contre le front Next.js démarré (`npm run dev`, port 3001) parlant au vrai back-end.

**Constat d'ouverture, plus sévère que §1** : au premier essai, **aucun compte plate-forme ni groupe ne pouvait atteindre son portail depuis l'écran**, quelles que soient les preuves API de §3.1/§3.2. La preuve `curl` avait établi que l'API fonctionnait ; elle n'avait jamais établi que l'écran l'appelait correctement, ni qu'il rendait une interface utilisable une fois la donnée reçue.

### 9.1 — Écarts trouvés et corrigés

| # | Écart | Gravité | Fichier(s) |
|---|---|---|---|
| **M-EX-16** | `app/platform/layout.tsx` et `app/group/layout.tsx` posaient une garde serveur en transmettant les **cookies** de la requête vers `/auth/me` / `/group/auth/me`. Or `@hotel-erp/auth` stocke la session **exclusivement en `localStorage`** (`session-store.ts`) — aucun cookie n'existe jamais. La garde échouait donc systématiquement et redirigeait vers `/login`, qui renvoyait ensuite l'utilisateur déjà connecté vers `/dashboard`. **Aucun compte, y compris `is_platform_admin`, ne pouvait jamais atteindre `/platform/*` ou `/group/*` depuis l'écran.** | **Critique, bloquant** | `app/platform/layout.tsx`, `app/group/layout.tsx` |
| **M-EX-17** | `login-page.tsx` redirigeait **toujours** vers `/dashboard` après connexion, quel que soit le compte — un `is_platform_admin` (aucun établissement) atterrissait sur un back-office vide ; un rôle groupe pur, pareil. Aucune branche vers `/platform/dashboard` ou `/group/dashboard` | **Critique** | `login-page.tsx` |
| **M-EX-18** | `GroupShell` (garde + sidebar + déconnexion) n'était câblé que dans **1 écran groupe sur 7** (`subscription`). Les 6 autres (`dashboard`, `establishments`, `establishments/[id]`, `members`, `brands`, `brands/[id]`) rendaient leur contenu **nu** — aucune sidebar, aucun bouton de déconnexion, sur l'écran le plus consulté du portail (le tableau de bord) | Élevée | `app/group/dashboard/page.tsx` + 5 autres |
| **M-EX-19** | `use-mutations.ts` (group-establishments) important `groupEstablishmentKeys` — nom inexistant (le bon export est `groupEstablishmentsKeys`, sans méthode `.detail()`) ; `brands-page.tsx` import dupliqué `Card, CardContent` — cassaient la compilation de `/group/establishments`, `/group/brands`, `/group/members`, `/group/subscription` (erreur de bundle partagé) | Élevée | `use-mutations.ts`, `use-group-establishments.ts`, `brands-page.tsx` |
| **M-EX-20** | **La plus large portée frontend de la session.** ~25 méthodes d'`api-client` établissement (`rooms`, `reservations`, `room-categories`, `notifications`, `inventory`, `purchasing`, `services`, `billing`, `pos`, `accounting`, `configuration`, `rate-plans`, `guests`/`loyalty`, `bi`/`complaints`/`reviews`, `folios`, `check-in`/`check-out`, `integrations`, `workflow-executions`, `sync/token`) appelaient l'API **sans le préfixe `/establishment`** — routes retirées le matin même (commit de nettoyage `S-É8`, 470 lignes, chantier 7) sans que le front soit mis à jour. **404 systématique sur la quasi-totalité de la donnée du back-office** — chaque écran affichait sa coquille (sidebar, titres) mais aucune donnée réelle | **Critique** | 19 fichiers sous `packages/api-client/src/modules/` |
| **M-EX-21** | `GetRoomListAction`/`RoomController` chargeaient la relation `category` sans `withCount('equipment')` — `RoomCategoryResource::equipment_count` plante (mode Eloquent strict) dès que M-EX-20 corrigé rend la route réellement atteignable | Élevée | `GetRoomListAction.php`, `RoomController.php` |
| **M-EX-22** | `IntegrationResource`, `IntegrationDetailResource`, `IntegrationIncidentResource` namespacés `App\Http\Resources` au lieu de `App\Http\Resources\Integration` (violation PSR-4) + `extends ApiResource` non importé une fois le namespace corrigé — masqué tant que rien n'appelait `/establishment/integrations` avec succès (cf. M-EX-20) | Élevée | 3 fichiers sous `app/Http/Resources/Integration/` |
| **M-EX-23** | `BackofficeShell` — le hook `useMemo` (calcul des breadcrumbs) était déclaré **après** un retour anticipé conditionnel (`if (!hydrated \|\| !session) return …`). Rules of Hooks violées : au premier rendu (session présente) le hook s'exécute, après déconnexion (session devient `null`) il est sauté — React détecte un nombre de hooks différent et plante le composant. **Le crash survenait précisément au moment de la déconnexion**, empêchant `router.push("/login")` d'aboutir : le bouton semblait ne rien faire | **Critique** (écran le plus utilisé) | `backoffice-layout.tsx` |
| **M-EX-24** | `account-page.tsx` — le bouton « Se déconnecter » appelait `signOut()` mais jamais `router.push("/login")` ensuite : la session était vidée mais l'écran restait affiché sur `/account` | Moyenne | `account-page.tsx` |
| **M-EX-25** | `offline-provider.tsx` — fetch direct hardcodé vers `/sync/token` (sans passer par le module `power-sync.ts`, donc sans le préfixe `/establishment`) — bloquait l'amorçage PowerSync sur tout le portail terminal (`/reception`, `/kds`) | **Critique** (portail terminal) | `offline-provider.tsx` |
| **M-EX-26** | Policies RLS `support_tickets_tenant_isolation` / `support_messages_tenant_isolation` sans `missing_ok = true` sur `current_setting('app.current_establishment_id')` — lève une erreur SQL dure (`SQLSTATE[42704]`) au lieu d'un filtre silencieux dès qu'aucun contexte établissement n'est posé (cas normal d'une requête plate-forme, `GET /platform/support/tickets`) | Élevée | Nouvelle migration `2026_08_09_000005_fix_support_tickets_rls_missing_ok.php` |

### 9.2 — Écarts trouvés, documentés sans correction

Conformément à la règle de la session (patch d'une ligne évidente seulement — au-delà, signaler) :

| # | Écart | Détail |
|---|---|---|
| **M-EX-27** | `GET /establishments/{id}` (route legacy `routes/api.php`, hors portail canonique) — le groupe de routes n'a **aucun** middleware `tenant` : `app.current_establishment_id` n'est jamais posé, la RLS bloque donc **structurellement** cette route pour tout établissement et tout utilisateur (404 systématique, pas un problème de droits). Fait partie du chantier séparé de migration des 62 routes (audit du matin §4) — mais celui-ci a un comportement **cassé**, pas seulement non-canonique |
| **M-EX-28** | `InventoryController::index` / `PurchasingController::index` — méthodes référencées par `routes/api.establishment.php` mais absentes de la classe (les vraies méthodes ont des noms différents par sous-ressource : `warehouses`, `items`, `purchaseOrders`, etc.) — 500 systématique sur `/establishment/inventory/*` et `/establishment/purchasing/*` |
| **M-EX-29** | `GetCategoriesAction` / `RoomCategoryController::index` — « Call to a member function first() on null » sur `/establishment/room-categories`, cause non élucidée dans le temps de la session (pas dans l'Action, pas dans la Resource, pas dans le modèle — probablement plus en amont, policy ou middleware) |
| **M-EX-30** | Plusieurs sous-routes appelées par le front n'existent **nulle part** côté backend, avec ou sans préfixe : `/departments` (bare — seul `/establishments/{id}/departments` existe), `/support/tickets` (côté établissement — seul `/platform/support/tickets` existe), `/establishments/{id}/structure/*` (bâtiments/ailes/étages — modèles et migration existent, aucune route), `/surveys*` (aucune route), `/establishment/configuration/policies?type=X` (existe uniquement en style chemin `/policies/{type}`, pas en query string) |
| **M-EX-31** | `/kds` (écran cuisine, portail terminal) — plante à l'affichage : `(tickets.data ?? []).map is not a function`. La forme de la réponse API (probablement une enveloppe paginée) ne correspond pas à ce qu'attend le composant (un tableau brut) |
| **M-EX-32** | `/platform/subscriptions` affiche par erreur le composant « État de **votre** abonnement SaaS » (`useCurrentSubscription`, pensé pour un propriétaire d'établissement) au lieu d'une vue cross-tenant — `/platform/all-subscriptions` existe séparément dans la sidebar et semble être l'écran correct. Un `platform.ts` du client API duplique par ailleurs les méthodes établissement de `subscription.ts` |
| **Note documentaire** | L'URL supposée du portail terminal dans le mandat de session (`http://localhost:3001/terminal`) **n'existe pas** — 404. Le groupe de routes Next.js `(terminal)` (parenthèses) ne préserve pas de segment `/terminal` dans l'URL ; les écrans réels sont `/reception` et `/kds`. À corriger dans la documentation de référence, ou à trancher si un préfixe `/terminal` explicite est souhaité (cohérence avec `/platform/*` et `/group/*`, qui sont des dossiers littéraux, pas des groupes de routes) |

### 9.3 — Portails réellement traversés en navigateur, résultat

| Portail | Login écran | Navigation sidebar | Données réelles affichées | Déconnexion écran |
|---|---|---|---|---|
| **Plate-forme** | ✅ | ✅ 8 écrans, aucun lien mort | ✅ (équipe, KPIs, tenants) | ✅ (après M-EX-16/17) |
| **Groupe** | ✅ | ✅ 5 écrans, aucun lien mort (après M-EX-18/19) | ✅ tableau de bord consolidé réel (2 établissements, 10 chambres) | ✅ (après M-EX-16/17) |
| **Établissement** | ✅ | ✅ 20 écrans, aucun lien mort | 🟡 partielle — voir M-EX-20/21/22 (corrigés) et M-EX-27 à M-EX-30 (restants) | ✅ (après M-EX-23/24 — le bug le plus sérieux de cette vague) |
| **Terminal** | ✅ | ✅ `/reception` complet et fonctionnel | ✅ `/reception` · 🔴 `/kds` plante (M-EX-31) | ✅ |

**Verdict** : les quatre portails se connectent, naviguent et se déconnectent correctement depuis l'écran — ce qui n'était vrai pour **aucun** avant cette deuxième vague. La donnée métier reste incomplète sur l'établissement (routes manquantes ou cassées, listées ci-dessus) — un chantier de raccordement à part, pas un défaut de connexion.

## 9. Références

- [`prompt-session-parcours-portails-2026-08-09.md`](prompt-session-parcours-portails-2026-08-09.md) — le mandat de cette session
- [`audit-portals-coverage-2026-08-09.md`](audit-portals-coverage-2026-08-09.md) — l'audit de présence que cette session vérifie par exécution
- [`plan.md`](plan.md) — chantier 7 (Niveau Groupe), mis à jour dans le même lot
- ADR-0033 (Global Scopes), ADR-0032 (RBAC granulaire), ADR-0004 (Lamport), ADR-0031 (trois portails)
