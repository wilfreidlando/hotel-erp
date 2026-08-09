# ADR-0033 — Stratégie de Global Scopes pour l'isolation multi-niveau

> **Statut** : Proposé · **Date** : 9 août 2026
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
lié par un trait, soutenue par un **contexte de session thread-local**
que les middlewares HTTP peuplent et que les scopes lisent.

### 2.1 Le contexte thread-local : `TenantContext`

```
App\Support\Tenant\TenantContext
  ├─ setPlatform(?PlatformActor $actor): void
  ├─ setGroup(?GroupActor $actor): void
  ├─ setEstablishment(?EstablishmentActor $actor): void
  ├─ platform(): ?PlatformActor
  ├─ group(): ?GroupActor
  ├─ establishment(): ?EstablishmentActor
  └─ clear(): void
```

- **Singleton applicatif** (Laravel `app()->singleton`), pas global PHP.
- **Pas statique** : respecte le cycle de vie Laravel, permet le test
  unitaire via `$context = $this->app->make(TenantContext::class)`.
- **Pas persisté en session** : il est posé **à chaque requête** par
  les middlewares `EnsurePlatformAdmin`, `EnsureGroupContext`,
  `ScopeToCurrentEstablishment`, à partir du JWT Sanctum ou du
  header `X-Establishment-Id`.
- **Pas de fallback `null`** dans les scopes : si le contexte est
  vide, le scope **lève** `MissingTenantContextException` (cf. §2.6).

### 2.2 Les trois scopes Eloquent

| Scope | Filtre posé | Lit | Quand il s'applique |
|---|---|---|---|
| `EstablishmentScope` | `WHERE establishment_id = ?` | `TenantContext::establishment()->id` | Toute table marquée `BelongsToEstablishment` |
| `GroupScope` | `WHERE group_id = ?` | `TenantContext::group()->id` | Toute table marquée `BelongsToGroup` (groupes, marques, départements transverses) |
| `PlatformScope` | aucun (voit tout) | n/a | Aucune table — la plateforme n'a pas de scope, elle agit **par rôle + permission** |

Une table peut porter **un trait unique** (le scope dominant) ou
**deux traits** si elle appartient à deux niveaux (`Room` →
`BelongsToEstablishment`, mais consultable par un acteur groupe via
un read model qui n'est pas `Room`). Dans ce dernier cas, la table
source n'est jamais requêtée directement par un acteur groupe — il
passe par un **View Model** (`GroupRoomConsolidation`) qui agrège.

### 2.3 Les trois traits

```
App\Models\Concerns\BelongsToEstablishment
  bootBelongsToEstablishment(): void
    → static::addGlobalScope(new EstablishmentScope);
    → static::creating(fn ($m) => $m->establishment_id ??= TenantContext::establishment()->id);

App\Models\Concerns\BelongsToGroup
  bootBelongsToGroup(): void
    → static::addGlobalScope(new GroupScope);
    → static::creating(fn ($m) => $m->group_id ??= TenantContext::group()->id);

App\Models\Concerns\HasLamportClock   // vient compléter ADR-0004
  bootHasLamportClock(): void
    → static::creating(fn ($m) => $m->lamport_seq = LamportCounter::next($m->establishment_id));
    → static::updating(fn ($m) => $m->lamport_seq = LamportCounter::next($m->establishment_id));
```

**Convention** : tout modèle qui porte un `establishment_id` porte
**obligatoirement** `BelongsToEstablishment`. Tout modèle qui porte
un `group_id` porte **obligatoirement** `BelongsToGroup`. Les deux
sont vérifiés par `tests/Architecture/TenantScopeCoverageTest.php`
(à ajouter au lot suivant).

### 2.4 Les trois scopes concrets

```
App\Models\Scopes\EstablishmentScope implements Scope
  apply(Builder $builder, Model $model): void
    → $builder->where($model->qualifyColumn('establishment_id'),
                      TenantContext::establishment()->id);

App\Models\Scopes\GroupScope implements Scope
  apply(Builder $builder, Model $model): void
    → $builder->where($model->qualifyColumn('group_id'),
                      TenantContext::group()->id);
```

### 2.5 Les exceptions de_scope

Trois cas où la clause ne doit **pas** s'appliquer automatiquement.
Ils sont explicites, jamais implicites, et chacun a son contrat :

| Cas | Mécanisme | Audit |
|---|---|---|
| **Audit plateforme** — l'éditeur liste tous les établissements d'un groupe | `Model::withoutGlobalScope(EstablishmentScope::class)->...` | `Sentry` breadcrumb + `actor_type = 'super_admin'` |
| **Consolidation groupe** — un responsable groupe voit les chambres de ses établissements | Lecture via un **Read Model** (`GroupRoomConsolidation`) qui n'est pas un `Eloquent Model`. Pas de `Room::query()` direct | Le contrôleur injecte `GroupRoomConsolidationRepository` |
| **Support borné** — un agent support accède à un établissement sous habilitation temporaire | `Model::withoutGlobalScope(...)->where('establishment_id', $h->target_establishment_id)` **uniquement** dans `SupportGrantController`, **avec** `SupportGrant` valide et non expiré (cf. ADR-0020) | Append dans `audit_logs` à chaque accès |

Aucun de ces cas ne contourne l'isolation **par défaut**. Le
contournement est explicite, tracé, et confiné à un fichier
identifié.

### 2.6 Échec de contexte = exception, pas résultat vide

Quand `TenantContext::establishment()` retourne `null` et qu'une
requête touche un modèle `BelongsToEstablishment`, le scope **lève**
`MissingTenantContextException` (500). C'est délibéré :

- Un `WHERE establishment_id = NULL` retourne **toujours** un
  ensemble vide (Postgres traite `NULL` comme « inconnu »). Cela
  ressemblerait à une isolation fonctionnelle, mais c'est un
  faux positif dangereux : un attaquant pourrait envoyer un header
  `X-Establishment-Id: null` et obtenir zéro résultat sans qu'on
  sache si l'isolation a fonctionné ou si la requête est vide.
- Une **exception explicite** remonte en CI, en test, et en
  monitoring. C'est ce qu'on veut.

### 2.7 Lien avec l'ADR-0004 (horloge de Lamport)

Le trait `HasLamportClock` s'inscrit dans la même logique :

- `lamport_seq` est posé **automatiquement** au `creating` /
  `updating`, via `LamportCounter::next($establishment_id)`.
- L'auto-incrémentation lit le compteur Redis scopé par
  établissement (cf. ADR-0004 §Decision).
- Une table offline-writable porte `BelongsToEstablishment` **et**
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
  `$context->setEstablishment($tenant)` dans le setUp, sans monter
  un client HTTP.
- **Cohérence avec ADR-0004** : la même approche par trait vaut pour
  l'horloge logique.
- **Compatible avec PowerSync** : les scopes s'appliquent **côté
  serveur** uniquement. Côté terminal (SQLite local), pas de scope
  global — le terminal est mono-établissement par construction.

### Négatives

- **Tout modèle tenant doit porter le trait.** Oubli = fuite. Atténué
  par `tests/Architecture/TenantScopeCoverageTest.php` qui scanne les
  migrations et assert que toute colonne `establishment_id NOT NULL`
  ou `group_id NOT NULL` voit son modèle annoté du trait
  correspondant.
- **Les jobs queue, commandes artisan, et seeders doivent amorcer
  le contexte.** Atténué par un `TenantContextBootServiceProvider`
  qui, selon le type d'entrée, amorce le contexte depuis la config,
  l'utilisateur courant, ou le payload du job. Cf. §5.
- **Read model obligatoire pour la consolidation groupe.** C'est
  plus de code, mais c'est le seul moyen de respecter la règle C11
  (« pas de mécanisme transversal qui neutralise le cloisonnement »).

---

## 4. Alternatives considérées

- **Row-Level Security Postgres** : pousser l'isolation dans la base.
  Rejetée — multiplie les contextes de connexion, complique les
  tests, ne couvre pas le terminal (SQLite local).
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
| 1 | Créer `TenantContext`, `EstablishmentScope`, `GroupScope`, `BelongsToEstablishment`, `BelongsToGroup`, `HasLamportClock` | 🟨 lot 1 du chantier 7 |
| 2 | Brancher `SetRequestContext` middleware sur `TenantContext::set*` | 🟨 lot 1 |
| 3 | Migrer les 10 modèles existants les plus touchés (`Room`, `Reservation`, `Folio`, `Payment`, `PosOrder`, `HousekeepingTask`, `MaintenanceTicket`, `InventoryMovement`, `Establishment`, `Group`) | 🟥 à faire |
| 4 | Écrire `tests/Architecture/TenantScopeCoverageTest.php` | 🟥 à faire |
| 5 | Activer `Room::withoutGlobalScope(EstablishmentScope::class)` dans les **trois** cas autorisés (§2.5) | 🟥 à faire — référencer chaque usage par commentaire `@audit-grant-id` |
| 6 | Documenter dans `task-routing.md` la règle « un modèle tenant porte **toujours** son trait » | 🟨 livré le 9 août 2026 |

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

- **Tenant context** — état thread-local qui porte l'identité de
  l'acteur courant à un instant T.
- **Global Scope** — clause Eloquent appliquée à toute requête d'un
  modèle, sauf `withoutGlobalScope(...)` explicite.
- **Read model** — classe non-Eloquent qui agrège des rows de
  plusieurs tables pour une vue spécifique (ici, la consolidation
  groupe). N'est pas un `Model`, n'est pas scopé.
- **Habilitation temporaire** — `SupportGrant` posé par
  `EnsurePlatformAdmin` quand l'éditeur intervient sur un tenant
  client. Tracée, bornée, auditée (ADR-0020).
