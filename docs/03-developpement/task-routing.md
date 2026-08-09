# Routing des tâches — où poser chaque changement

> **Statut** : chantier 7, fondation — première publication le 9 août 2026.
> **But** : pour chaque type de tâche, indiquer l'endroit précis du code et de la documentation à modifier, sans avoir à relire toute l'architecture à chaque intervention.

**Pourquoi ce document** : la fondation est en place (trois portails structurellement séparés, RBAC à trois périmètres, 18 middlewares disponibles, 26 domaines métier, ~100 permissions catalogue). Mais ces fondations ne sont utiles que si **chaque petite tâche sait où aller** sans dévier du modèle. Ce fichier est la table de routage.

**Comment l'utiliser** :
1. Identifier le **type de tâche** dans la colonne de gauche.
2. Suivre la **colonne de droite** : chaque ligne est un endroit **physique** du dépôt à ouvrir. Si plusieurs lignes, toutes doivent être touchées dans le même lot.
3. À la fin, vérifier la **checklist de fin de lot** (§8) — c'est la définition de terminé appliquée.

---

## 1. Ajouter ou modifier une route API

| Question | Réponse |
|---|---|
| **Quel fichier de routes** ? | Selon le périmètre : `routes/api.platform.php` (éditeur), `routes/api.group.php` (siège client), `routes/api.establishment.php` (établissement + terminal). **Ne pas ajouter dans `routes/api.php`** (cf. audit du 9 août 2026 — fichier résiduel en cours de retrait) |
| **Quel middleware** ? | Plateforme : `[auth:sanctum, platform.admin]`. Groupe : `[auth:sanctum, group.context]`. Établissement back-office : `[auth:sanctum, ScopeToCurrentEstablishment::class]`. Terminal / sync : `[auth:sanctum, 'tenant']`. Voir [structure-cible §S14](structure-cible.md#6-structure-du-service-applicatif) |
| **Faut-il une permission fine** ? | Oui si la route n'est pas implicitement déjà couverte par le rôle de la personne (ex. `group.dashboard.view` est imposée par middleware `require.permission:`, pas par le rôle `responsable_groupe` seul). Voir [task-routing §6](#6-ajouter-une-permissionfine--un-rôlecatalogue) |
| **Quel contrôleur** ? | Le contrôleur **existe déjà** dans `app/Http/Controllers/Api/V1/<Périmètre>/<Module>/<Entité>Controller.php`. Si non, créer un nouveau contrôleur dans le namespace du périmètre — voir §2 |
| **Test à ajouter** | `tests/Feature/Api/V1/<Périmètre>/<Module>/<Entité><Action>Test.php`. Pour la plateforme, sous `tests/Feature/Api/V1/Platform/`. Voir §4 |
| **Doc à mettre à jour** | Si la route incarne une nouvelle règle métier : `docs/01-metier/modules/<M-NN>.md` (règles numérotées) **dans le même lot** |

---

## 2. Ajouter ou modifier un contrôleur

| Question | Réponse |
|---|---|
| **Où placer le contrôleur** | `app/Http/Controllers/Api/V1/<Périmètre>/<Module>/<Action>Controller.php`. Le périmètre est `Platform`, `Group`, `Establishment`, ou `Auth`. Le module suit le nom du domaine métier (`Room`, `Reservation`, `Folio`, etc.) |
| **Que doit-il contenir** | **Valider, déléguer, restituer.** Aucune règle métier. Si le contrôleur dépasse quelques dizaines de lignes, c'est qu'une règle s'y est glissée — l'extraire vers une `Action` |
| **Quelle règle de dépendance** | Le contrôleur dépend du **socle partagé** (`app/Support/`, `app/Domain/Shared/`) et de son **domaine métier**. Il ne dépend jamais d'un autre périmètre (jamais d'import croisé `Platform → Group → Establishment`). La règle `dependency-cruiser no-cross-portal-imports-*` le vérifie |
| **Quelle ressource de sortie** | `app/Http/Resources/Api/V1/<Périmètre>/<Module>/<Entité>Resource.php` — un Resource par format de sortie, jamais un tableau associatif inline |
| **Quelle FormRequest** | `app/Http/Requests/Api/V1/<Périmètre>/<Module>/<Action>Request.php` — validation en entrée, jamais dans le contrôleur |
| **Quelle Action** | `app/Domain/<Module>/Actions/<Action>Action.php` — porte la règle métier. Le contrôleur appelle l'Action. Cf. §3 |

---

## 3. Ajouter ou modifier une règle métier (Action)

| Question | Réponse |
|---|---|
| **Où placer l'Action** | `app/Domain/<Module>/Actions/<Action>Action.php`. Le `<Module>` est le domaine métier (Room, Reservation, Folio, Billing, etc.) — **aligné sur les 42 fiches modules M1 → M42**. Un dossier sans fiche correspondante est une anomalie (règle S6) |
| **Que doit-elle étendre** | `App\Support\BaseAction` (fournit `transaction()`, `authorize()`, `event()`, `emit()`) |
| **Quels inputs** | Un `Input` immuable (`final readonly class`) : `app/Domain/<Module>/Actions/Inputs/<Action>Input.php`. Factory `fromRequest(Request)` qui valide les champs. Pas de tableau associatif |
| **Quels outputs** | Soit le modèle Eloquent (muté), soit un DTO. Pas de `array` |
| **Quelles autorisations** | L'Action ne connaît pas le middleware HTTP. Elle appelle `PermissionChecker::userCan($user, $permission, $scope)` si elle veut une règle sensible. Sinon, le middleware HTTP suffit |
| **Quels événements** | Toute action métier significative émet un événement : `app/Domain/<Module>/Events/<Something>Happened.php`. Horodaté au **fait**, pas au traitement. Le module émetteur ne connaît pas ses consommateurs |
| **Quelle transaction** | Toute mutation de plus d'une ligne passe par `$this->transaction(function () { ... })`. Une règle métier est **atomique** ou n'est pas |
| **Quelle idempotence** | Toute mutation de données financières porte une `idempotency_key`. Cf. règle argent (cf. `.claude/rules/service.md`) |
| **Test à ajouter** | `tests/Unit/Domain/<Module>/Actions/<Action>ActionTest.php` — test **unitaire**, sans réseau, sans HTTP, sans base. C'est la règle C6 : une règle métier vit dans une unité testable sans interface et sans réseau |
| **Doc à mettre à jour** | `docs/01-metier/modules/<M-NN>.md` — la règle numérotée correspondante. **Dans le même lot que le code.** Cf. règle C37 |

### 3.1 Pattern trait + scope (ADR-0033) — l'isolation automatique au niveau modèle

L'isolation par établissement vit à **deux barrières indépendantes** (règle C11). Le middleware HTTP est la première ; le **Global Scope Eloquent** est la deuxième.

| Concept | Emplacement | Quand l'utiliser |
|---|---|---|
| **`TenantContext`** | `app/Support/Tenant/TenantContext.php` | **Toujours** poser le contexte au début de la requête (déjà fait par `SetRequestContext`). Lire via `app(TenantContext::class)->establishment()`. |
| **Trait `BelongsToEstablishment`** | `app/Models/Concerns/BelongsToEstablishment.php` | **Tout modèle qui porte une colonne `establishment_id`.** Le trait enregistre `EstablishmentScope` au boot et pose `establishment_id` automatiquement à la création. |
| **Trait `BelongsToGroup`** | `app/Models/Concerns/BelongsToGroup.php` | **Tout modèle qui porte une colonne `group_id`.** Idem, scope `GroupScope`. |
| **Trait `HasLamportClock`** | `app/Models/Concerns/HasLamportClock.php` | Toute table offline-writable (cf. ADR-0004). Pose `lamport_seq` automatiquement au `creating` / `updating` via `LamportCounter::next($establishment_id)`. |
| **Global Scope `EstablishmentScope`** | `app/Models/Scopes/EstablishmentScope.php` | Enregistré par `BelongsToEstablishment`. Pose `WHERE establishment_id = ?` à toute requête. |
| **Global Scope `GroupScope`** | `app/Models/Scopes/GroupScope.php` | Enregistré par `BelongsToGroup`. Pose `WHERE group_id = ?` à toute requête. |

**Règles d'or** :
- Un modèle qui porte `establishment_id` **doit** utiliser `BelongsToEstablishment`. C'est vérifié par `tests/Architecture/TenantScopeCoverageTest.php`.
- **Ne jamais** écrire `Model::query()->where('establishment_id', ...)` manuellement. Le scope le fait.
- **Trois exceptions** autorisées au `withoutGlobalScope(EstablishmentScope::class)` : audit plateforme, consolidation groupe via read model, support sous habilitation temporaire. Chacune doit porter un commentaire `@audit-grant-id` pointant vers l'ADR qui l'autorise.
- Le scope lève `MissingTenantContextException` (500) si `TenantContext` est vide. C'est délibéré — un résultat vide伪装 une isolation qui n'a pas eu lieu.
- Le `TenantContext` est posé par middleware HTTP. Pour les **jobs queue**, **commandes artisan**, **seeders**, amorcer le contexte dans le `ServiceProvider` ou un middleware de boot (cf. ADR-0033 §5).

**Pourquoi cette double barrière** : si quelqu'un retire `ScopeToCurrentEstablishment` d'une route, le middleware ne jette plus — mais le Global Scope continue de filtrer. Si quelqu'un retire le Global Scope d'un modèle (refactor maladroit), le middleware jette avant que la requête parte. Aucune des deux barrières ne doit pouvoir être retirée sans casser l'autre.

---


---

## 4. Écrire un test

| Type de test | Emplacement | Cible | Réseau / DB |
|---|---|---|---|
| **Unitaire d'Action** | `tests/Unit/Domain/<Module>/Actions/<Action>ActionTest.php` | Une règle métier | Non |
| **Unitaire de modèle** | `tests/Unit/Domain/<Module>/Models/<Model>Test.php` | Invariants de domaine | Non (mock Repository si besoin) |
| **Unitaire d'Event** | `tests/Unit/Domain/<Module>/Events/<Event>Test.php` | Sérialisation + horodatage | Non |
| **Unitaire de Resource** | `tests/Unit/Http/Resources/<Resource>Test.php` | Format de sortie | Non |
| **Feature API** | `tests/Feature/Api/V1/<Périmètre>/<Module>/<Action>Test.php` | Endpoint HTTP complet | DB in-memory ou test DB |
| **Feature multi-tenant** | `tests/Feature/MultiTenant/<Scenario>Test.php` | Isolation entre établissements | DB in-memory + deux tenants |
| **Feature RBAC** | `tests/Feature/Rbac/<Périmètre>/<Permission>Test.php` | Une permission catalogue | DB + utilisateur réel |
| **Architecture** | `tests/Architecture/<Rule>Test.php` | Règle statique (lint) | Non |
| **Sync offline** | `tests/Feature/Offline/<Domain>UploadTest.php` | Remontée d'un fait hors-ligne | Mock PowerSync + DB |

**Important** : un test ne doit jamais tester une règle métier **par l'interface**. Si le test démarre Laravel et un client HTTP pour vérifier qu'un check-in refuse un client blacklisté, c'est que la règle n'est pas dans une Action — corriger le code, pas le test.

---

## 5. Ajouter une migration

| Question | Réponse |
|---|---|
| **Où placer la migration** | `database/migrations/<YYYY_MM_DD_HHMMSS>_<description>.php`. **Ordre alphabétique chronologique** |
| **Que doit-elle porter** | Schéma uniquement. **Aucune** règle métier, aucune valeur par défaut qui varie d'un hôtel à l'autre |
| **Le seed associé** | `database/seeders/<Table>Seeder.php` si données de démo. **Jamais** dans la migration |
| **L'invalidation du cache** | Si la migration touche une table lue par PowerSync, mettre à jour `docs/architecture/powersync-sync-rules.yml` (cf. §9) **dans le même lot** |
| **Test à ajouter** | `tests/Feature/MultiTenant/<Table>IsolationTest.php` — prouver qu'un `WHERE establishment_id = ?` est posé partout |

---

## 6. Ajouter une permission fine ou un rôle catalogue

| Question | Réponse |
|---|---|
| **Permission plateforme** | Ajouter dans `app/Domain/Identity/Enums/Permission.php` (enum fermé — `catalog()` l'expose). Convention : `<scope>.<module>.<object>.<action>` (cf. règle D-021) |
| **Rôle plateforme** | **Impossible.** Le catalogue plateforme est **fermé** (D-021 §2) — l'éditeur ne peut pas créer de rôles plateforme. Seul l'audit et la consultation sont ouverts |
| **Rôle établissement** | Catalogue par défaut dans `database/seeders/RoleAndPermissionCatalogSeeder.php`. Le directeur peut créer des rôles customs via `/establishment/roles` |
| **Permission granulaire** | Toute nouvelle permission doit figurer dans : (a) l'enum `Permission`, (b) la matrice UI du portail concerné (`/platform/permissions`, `/group/permissions`, `/establishment/permissions`), (c) au moins un rôle catalogue qui la porte |
| **Test à ajouter** | `tests/Feature/Rbac/<Périmètre>/<Permission><Action>Test.php` — preuve que la permission est appliquée |
| **Doc à mettre à jour** | Si la permission porte une nouvelle règle métier, l'ajouter à la fiche module. **Sinon**, l'enum est sa propre documentation |

---

## 7. Travailler sur le hors-ligne (PowerSync)

| Question | Réponse |
|---|---|
| **Quelle table est concernée** | Vérifier qu'elle est dans `docs/architecture/powersync-sync-rules.yml`. **Si elle n'y est pas, la réponse est : elle ne devrait pas être streamée.** Ajouter une entrée `excluded_tables` si la table est financière |
| **Ajouter un bucket** | Éditer `docs/architecture/powersync-sync-rules.yml`. **Règle absolue** : tout bucket DOIT filtrer par `establishment_id = jwt.claims.establishment_id` et lister `roles[]` + `permissions[]`. Pas d'exception |
| **Ajouter un test d'isolation** | `tests/Feature/MultiTenant/PowerSyncIsolationTest.php` — prouver qu'un JWT `establishment_id=A` ne reçoit **aucune** row où `establishment_id=B` |
| **Donnée financière** | **Pas de bucket.** `excluded_tables` doit la lister. Toute écriture passe par `/api/v1/sync/*` en ligne, validée par une `Action`, jamais par le contrôleur |
| **Conflit** | `last_write_wins` via `lamport_seq` (cf. ADR-0004) **uniquement** pour les données non financières (chambres, statuts). Pour toute donnée financière : `idempotency_reject` côté serveur. Pas d'écrasement, jamais |

---

## 8. Travailler sur le frontend

| Question | Réponse |
|---|---|
| **Quelle surface** | `apps/app/app/(platform)/` (éditeur), `(group)/` (siège client), `(backoffice)/` (établissement), `(terminal)/` (terrain). **Une surface = une route Next.js avec son propre `(group)` de routing**. Pas d'import croisé — `dependency-cruiser` le vérifie |
| **Quel package de primitives** | `packages/ui/` (socle partagé). **Aucun composant métier** n'y vit |
| **Quels tokens** | `apps/app/app/globals.css` + `tailwind.config.ts` (cf. D-041, IBM Plex Sans + Mono). **Pas de couleur en dur**, **pas de chaîne en dur** — tout passe par `t("...")` (i18n fr/en) |
| **Où mettre la feature** | `apps/app/src/features/<domaine>/<feature>.ts` (hook, état, queries) — par surface + par module |
| **Où mettre le layout** | `apps/app/src/presentation/layouts/<surface>/` — server-side gate, shell, sidebar |
| **Où mettre l'écran** | `apps/app/app/(<surface>)/<route>/page.tsx` |
| **Test à ajouter** | `apps/app/src/presentation/layouts/<surface>/<layout>.test.tsx` (vitest) + test manuel via `pnpm dev` + `webapp-testing` skill |

---

## 9. Modifier la documentation

| Type de modification | Emplacement | Règle |
|---|---|---|
| **Règle métier numérotée** | `docs/01-metier/modules/<M-NN>.md` | Format : numéro, source (specs / déduit / tranché), formulation. **Dans le même lot que le code.** |
| **Décision d'architecture** | `docs/decisions/<NNNN>-<slug>.md` (nouvelles à partir de 0031) | Avant le code, jamais après. Cf. règle C4 |
| **Cadrage (portée / report)** | `docs/00-vision/journal-decisions.md` | Entrée numérotée `D-NNN`. **On ne réécrit jamais**, on supersède |
| **Structure cible / conventions** | `docs/02-architecture/conventions.md` + `docs/03-developpement/structure-cible.md` | Si la convention change, un ADR le documente |
| **Plan d'exécution** | `docs/05-execution/plan.md` | L'état se met à jour **dans le même lot** que le code — sinon il est faux dès le lendemain |
| **Audit daté** | `docs/05-execution/audit-<sujet>-<YYYY-MM-DD>.md` | Constat factuel, daté, lié au plan |

---

## 10. Checklist de fin de lot (les trois questions)

Avant de dire « c'est fait », passer ces trois questions dans l'ordre ([definition-of-done.md](definition-of-done.md)) :

1. **Si le réseau tombe maintenant, que se passe-t-il ?** Et ce qui est écrit, où va-t-il ? — Si la réponse est « la donnée reste sur la tablette et n'est jamais facturée », le chantier n'est pas terminé. Cf. règle `D-038`.
2. **Un autre établissement peut-il voir cette donnée ?** Si ce n'est pas prouvé par un test, la réponse est peut-être oui. Tester avec deux établissements concurrents.
3. **Cette règle est-elle vérifiable sans ouvrir l'interface ?** Sinon elle est au mauvais endroit. Extraire l'Action ou le Use Case.

Si l'une des trois réponses est insatisfaisante, **reprendre le code** — pas la doc. La doc est la cible, le code est en cours de rattrapage.

---

## 11. Quand ce document ne suffit pas

Ce fichier couvre les tâches courantes. Pour les chantiers inhabituels — refonte d'un domaine complet, ajout d'une nouvelle surface, intégration d'un fournisseur de paiement — revenir à :

- [`docs/README.md`](../README.md) — point d'entrée de la documentation.
- [`docs/02-architecture/separation-des-portails.md`](../02-architecture/separation-des-portails.md) — frontières structurelles.
- [`docs/02-architecture/conventions.md`](../02-architecture/conventions.md) — conventions de nommage et d'organisation.
- Le **porteur produit** — pour toute décision qui touche au métier ou au modèle.

Ne **jamais** trancher seul une règle métier ambiguë (règle C2 d'AGENTS.md). Signaler, proposer, attendre l'arbitrage.
