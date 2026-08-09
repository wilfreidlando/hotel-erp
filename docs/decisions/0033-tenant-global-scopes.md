# ADR-0033 — Stratégie de Global Scopes pour l'isolation multi-niveau

> **Statut** : Acté · **Date** : 9 août 2026
> **Décideurs** : porteur produit
> **Fonde** : D-038, P5, P14, ADR-0004, ADR-0031, ADR-0032
> **Refs** : `structure-cible.md §S14`, `conventions.md §C11`, ADR-0020

---

## 1. Problème

L'isolation par établissement vit **aujourd'hui à un seul endroit** :
le middleware HTTP `ScopeToCurrentEstablishment` (cf. audit du 9 août
2026, `audit-api-middleware-2026-08-09.md`). Ce middleware :

- jette une `EstablishmentContextMissingException` (409) si le header
  `X-Establishment-Id` est absent,
- attache `current_establishment_id` à la requête via `SetRequestContext`,
- ne pose **aucune** clause SQL — il se contente de publier la valeur.

Conséquence : la barrière repose sur **chaque requête, dans chaque
contrôleur, chaque action, chaque test**, qui doit appliquer
manuellement `->where('establishment_id', current('establishment_id'))`.
Un oubli = traversée de frontière silencieuse. Un test qui ne passe
pas par le middleware (commande artisan, job queue, batch import) =
traversée de frontière silencieuse.

Laravel offre depuis longtemps le mécanisme idoine — **Global Scope
Eloquent** — qui pose la clause `WHERE` au niveau du modèle. Combiné
à un **trait** qui enregistre le scope à la construction du modèle,
on obtient l'auto-application systématique.

Le passage à **trois niveaux** (plateforme, groupe, établissement)
rend la stratégie indispensable : il y a maintenant **trois contextes
à propager**, **trois barrières à empiler**, et **deux barrières
indépendantes** à garantir (cf. règle C11 : « isolation à deux niveaux
indépendants »).

---

## 2. Décision

Adopter une **architecture de Global Scopes à trois couches**, chacun
lié par un trait, soutenue par des **contextes de session thread-local**
que les middlewares HTTP peuplent et que les scopes lisent.

### 2.1 Les deux contextes : `TenancyContext` (établissement) + `GroupContext` (groupe)

```
App\Support\Tenancy\Contracts\TenancyContext
  ├─ currentEstablishmentId(): ?string
  ├─ currentTerminalId(): ?string
  ├─ currentUserId(): ?string
  ├─ set(?string $est, ?string $term, ?string $user): void
  └─ reset(): void

App\Support\Tenancy\Contracts\GroupContext
  ├─ currentGroupId(): ?string
  ├─ set(?string $groupId): void
  └─ reset(): void
```

- **Singletons applicatifs** (Laravel `app()->singleton`), pas
  globals PHP.
- **Pas statiques** : respectent le cycle de vie Laravel, permettent
  le test unitaire via `app(TenancyContext::class)`.
- **Pas persistés en session** : ils sont posés **à chaque requête**
  par les middlewares `ScopeToCurrentEstablishment` (établissement)
  et `EnsureGroupContext` (groupe), à partir du JWT Sanctum ou du
  header `X-Establishment-Id` / `X-Group-Id`.
- **Pas de fallback `null`** dans les scopes : si le contexte est
  vide, le scope applique la clause sentinelle `1 = 0` (cf. §2.6).

### 2.2 Les deux scopes Eloquent

| Scope | Filtre posé | Lit | Quand il s'applique |
|---|---|---|---|
| `TenantScope` (existant) | `WHERE establishment_id = ?` | `TenancyContext::currentEstablishmentId()` | Toute table marquée `BelongsToTenant` (107 modèles au 9 août 2026) |
| `GroupScope` (nouveau, 9 août 2026) | `WHERE group_id = ?` | `GroupContext::currentGroupId()` | Toute table marquée `BelongsToGroup` (1 modèle au 9 août 2026 — `Brand`) |
| **Pas de `PlatformScope`** | aucun (voit tout) | n/a | Aucune table — la plateforme n'a pas de scope, elle agit **par rôle + permission** |

Une table peut porter **un trait unique** (le scope dominant) ou
**deux traits** si elle appartient à deux niveaux (`Room` →
`BelongsToTenant`, mais consultable par un acteur groupe via
un read model qui n'est pas `Room`). Dans ce dernier cas, la table
source n'est jamais requêtée directement par un acteur groupe — il
passe par un **Read Model** (`GroupRoomConsolidation`) qui agrège.

### 2.3 Les deux traits

```
App\Support\Tenancy\BelongsToTenant    (existant)
  bootBelongsToTenant(): void
    → static::addGlobalScope(new TenantScope);
    → static::creating(fn ($m) => $m->establishment_id ??= $ctx->currentEstablishmentId());

App\Support\Tenancy\BelongsToGroup     (nouveau, 9 août 2026)
  bootBelongsToGroup(): void
    → static::addGlobalScope(new GroupScope);
    → static::creating(fn ($m) => $m->group_id ??= $ctx->currentGroupId());
```

**Convention** : tout modèle qui porte un `establishment_id` porte
**obligatoirement** `BelongsToTenant`. Tout modèle qui porte
un `group_id` porte **obligatoirement** `BelongsToGroup`. Les deux
sont vérifiés par `tests/Architecture/TenantScopeCoverageTest.php`.

`HasLamportClock` (ADR-0004) s'articule autour du même pattern
mais reste hors de cette ADR — il a son cycle de vie propre
(Redis counter).

### 2.4 Les scopes concrets

```
App\Support\Tenancy\TenantScope implements Scope
  apply(Builder $builder, Model $model): void
    → if (tenancy.disabled) return;
    → if ($ctx->currentEstablishmentId() === null) { $builder->whereRaw('1 = 0'); return; }
    → $builder->where($model->getTable() . '.establishment_id', $ctx->currentEstablishmentId());

App\Support\Tenancy\GroupScope implements Scope
  apply(Builder $builder, Model $model): void
    → if (group.scope.disabled) return;
    → if ($ctx->currentGroupId() === null) { $builder->whereRaw('1 = 0'); return; }
    → $builder->where($model->getTable() . '.group_id', $ctx->currentGroupId());
```

### 2.5 Les exceptions de_scope

Trois cas où la clause ne doit **pas** s'appliquer automatiquement.
Ils sont explicites, jamais implicites, et chacun a son contrat :

| Cas | Mécanisme | Audit |
|---|---|---|
| **Audit plateforme** — l'éditeur liste tous les établissements d'un groupe | `Model::withoutTenancy()->...` (proxy statique fourni par `BelongsToTenant`) | `Sentry` breadcrumb + `actor_type = 'super_admin'` |
| **Consolidation groupe** — un responsable groupe voit les chambres de ses établissements | Lecture via un **Read Model** (`GroupRoomConsolidation`) qui n'est pas un `Eloquent Model`. Pas de `Room::query()` direct | Le contrôleur injecte `GroupRoomConsolidationRepository` |
| **Support borné** — un agent support accède à un établissement sous habilitation temporaire | `Model::withoutTenancy()->where('establishment_id', $h->target_establishment_id)` **uniquement** dans `SupportGrantController`, **avec** `SupportGrant` valide et non expiré (cf. ADR-0020) | Append dans `audit_logs` à chaque accès |

Aucun de ces cas ne contourne l'isolation **par défaut**. Le
contournement est explicite, tracé, et confiné à un fichier
identifié.

### 2.6 Échec de contexte = `1 = 0`, pas résultat vide silencieux — **révision 9 août 2026**

**Révision par rapport à la version initiale** : la première
proposition de cette ADR suggérait de lever
`MissingTenantContextException` (500) quand le contexte est vide.
**L'implémentation réelle** (cf. `app/Support/Tenancy/TenantScope.php`)
opte pour `whereRaw('1 = 0')`, et l'analyse a posteriori justifie ce
choix :

- Une **exception** 500 en production masque un vrai bug d'isolation
  derrière une erreur serveur. C'est bruyant — utile en CI, contre-
  productif en prod pour les requêtes légitimes (rappels de jobs
  asynchrones, console commands sans contexte).
- Un `1 = 0` retourne **zéro row** — c'est vide, mais **c'est vide
  partout, pas vide pour un autre tenant**. La requête ne peut pas
  accidentellement renvoyer des rows d'un autre établissement, parce
  qu'elle n'en renvoie aucun.
- La **vraie barrière** qui distingue « contexte manquant » d'
  « isolation fonctionnelle » est la **PG row-level security policy**
  (déjà en place sur les tables migrées) : si la session Postgres
  n'a pas le bon `app.current_establishment_id`, la policy refuse
  l'accès indépendamment de ce que la requête demande.
- En CI et en test, les `Architecture` tests
  (`TenantScopeCoverageTest`) prouvent que le scope applique bien
  `1 = 0` quand le contexte est vide. C'est l'erreur qui remonte.

**Conclusion** : `1 = 0` côté Eloquent + RLS Postgres en backstop +
tests d'architecture en CI. La règle « ne jamais renvoyer un row
d'un autre tenant » est tenue par les trois mécanismes ensemble.

### 2.7 Lien avec l'ADR-0004 (horloge de Lamport)

`HasLamportClock` reste un trait séparé, aligné sur le même
pattern :

- `lamport_seq` est posé **automatiquement** au `creating` /
  `updating`, via `LamportCounter::next($establishment_id)`.
- L'auto-incrémentation lit le compteur Redis scopé par
  établissement (cf. ADR-0004 §Decision).
- Une table offline-writable porte `BelongsToTenant` **et**
  `HasLamportClock`.

Le lien est documenté dans les deux ADR : `0033 §2.7` ← `0004 §Decision`.

---

## 3. Conséquences

### Positives

- **Deux barrières indépendantes** : middleware HTTP **+** Global Scope
  Eloquent. Si quelqu'un retire le middleware, la deuxième tient.
  Si quelqu'un retire le scope, le middleware jette avant que la
  requête ne parte.
- **Plus de clause manuelle** : `Room::query()` est sûr par défaut,
  sans `where('establishment_id', ...)`. Le code applicatif se
  concentre sur la logique métier, pas sur la plomberie d'isolation.
- **Testabilité** : on peut tester une règle métier en posant
  `$ctx->set($est, $term, $user)` dans le setUp, sans monter
  un client HTTP.
- **Cohérence avec ADR-0004** : la même approche par trait vaut pour
  l'horloge logique.
- **Compatible avec PowerSync** : les scopes s'appliquent **côté
  serveur** uniquement. Côté terminal (SQLite local), pas de scope
  global — le terminal est mono-établissement par construction.
- **Symétrie tenant ↔ groupe** : `BelongsToTenant` et `BelongsToGroup`
  exposent la même API statique (`bootXxx`, `withoutTenancy()` /
  `withoutGroupScope()`, `currentXxxId()`). Le passage de l'un à
  l'autre ne demande pas de réapprentissage.

### Négatives

- **Tout modèle tenant doit porter le trait.** Oubli = fuite. Atténué
  par `tests/Architecture/TenantScopeCoverageTest.php` (livré le
  9 août 2026) qui scanne les modèles et assert que toute colonne
  `establishment_id` (resp. `group_id`) voit son modèle annoté du
  trait correspondant.
- **Les jobs queue, commandes artisan, et seeders doivent amorcer
  le contexte.** Atténué par `DomainServiceProvider::register()` qui
  bind les contextes en singleton, et par les middlewares HTTP qui
  les peuplent à chaque requête. Pour les workers et les commandes,
  un `TenantContextBootServiceProvider` ou un middleware de boot
  explicite est nécessaire — chantier séparé.
- **Read model obligatoire pour la consolidation groupe.** C'est
  plus de code, mais c'est le seul moyen de respecter la règle C11
  (« pas de mécanisme transversal qui neutralise le cloisonnement »).

---

## 4. Alternatives considérées

- **Row-Level Security Postgres seule** : pousser l'isolation dans
  la base. **Rejetée** comme stratégie unique, **gardée comme
  backstop** (cf. §2.6). Multiplie les contextes de connexion,
  complique les tests, ne couvre pas le terminal (SQLite local).
- **Middleware Eloquent `addEloquentListener('select')`** : intercepter
  toutes les requêtes SQL. Rejetée — fragile, magic, difficile à
  tester, incompatible avec `Model::withoutGlobalScopes()` quand un
  audit légitime le demande.
- **Repository pattern obligatoire** : tous les accès passent par un
  repository qui pose la clause. Rejetée — double le nombre de
  classes, ne protège pas des `Model::query()` directs accidentels.
- **Trait seul, sans scope global** : un trait qui wrap chaque
  méthode. Rejetée — n'empêche pas `Room::query()->get()` direct.

---

## 5. Plan d'application

| # | Étape | Statut |
|---|---|---|
| 1 | Créer `TenancyContext`, `TenantScope`, `BelongsToTenant` | ✅ déjà livré (107 modèles) |
| 2 | Brancher `SetRequestContext` middleware sur `TenancyContext::set*` | ✅ déjà livré |
| 3 | Migrer les 10 modèles existants les plus touchés (`Room`, `Reservation`, `Folio`, `Payment`, `PosOrder`, `HousekeepingTask`, `MaintenanceTicket`, `InventoryMovement`, `Establishment`, `Group`) | ✅ déjà livré — les 10 utilisent `BelongsToTenant` |
| 4 | Créer `GroupContext`, `RequestGroupContext`, `GroupScope`, `BelongsToGroup` | ✅ livré le 9 août 2026 (cette livraison) |
| 5 | Brancher `EnsureGroupContext` middleware sur `GroupContext::set` | ✅ livré le 9 août 2026 |
| 6 | Appliquer `BelongsToGroup` au modèle `Brand` et nettoyer `BrandController::index` (suppression du filtre manuel `group_id`) | ✅ livré le 9 août 2026 |
| 7 | Écrire `tests/Architecture/TenantScopeCoverageTest.php` (couverture + symétrie + comportement des scopes) | ✅ livré le 9 août 2026 |
| 8 | Identifier les autres modèles avec `group_id` (rôles groupe, membres, départements transverses) et leur appliquer `BelongsToGroup` | 🟥 chantier séparé |
| 9 | Activer `Room::withoutTenancy()` dans les **trois** cas autorisés (§2.5) — référencer chaque usage par commentaire `@audit-grant-id` | 🟥 chantier séparé |

---

## 6. Critère de ré-évaluation

- Si un test d'isolation cross-tenant échoue (un test devrait prouver
  qu'un acteur établissement A ne voit jamais un row d'établissement B),
  la décision est invalidée et on reprend.
- Si un read model de consolidation groupe dépasse 10 fichiers de
  code, on remet en cause la stratégie (probable signal que la
  consolidation demande un module dédié, pas une rustine sur les
  Global Scopes).

---

## 7. Glossaire opérationnel

- **TenancyContext** — singleton Laravel qui porte
  `current_establishment_id`, `current_terminal_id`,
  `current_user_id` pour la requête en cours. Lu par
  `BelongsToTenant` et `TenantScope`.
- **GroupContext** — singleton symétrique pour `current_group_id`.
  Lu par `BelongsToGroup` et `GroupScope`.
- **Global Scope** — clause Eloquent appliquée à toute requête d'un
  modèle, sauf `withoutGlobalScope(...)` explicite.
- **`1 = 0`** — clause sentinelle posée par les scopes quand le
  contexte est vide. Renvoie zéro row, jamais les rows d'un autre
  tenant. Cf. §2.6.
- **Read model** — classe non-Eloquent qui agrège des rows de
  plusieurs tables pour une vue spécifique (ici, la consolidation
  groupe). N'est pas un `Model`, n'est pas scopé.
- **Habilitation temporaire** — `SupportGrant` posé par
  `EnsurePlatformAdmin` quand l'éditeur intervient sur un tenant
  client. Tracée, bornée, auditée (ADR-0020).
