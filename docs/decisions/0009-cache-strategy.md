# ADR-0009 — Stratégie de cache (Redis + tags + invalidation par event)

- **Status** : Accepted
- **Date** : 2026-07-13
- **Deciders** : Architecte
- **Related** : ADR-0002 (multi-tenant), ADR-0006 (notifications), AGENTS.md §"Tech stack"

## Context

L'ERP sert des hôtels, chaînes et groupes. Les écrans chauds (rack de chambres, planning de
réservations, dashboard d'occupations, tarifs) re-lisent souvent les mêmes données dans une fenêtre
de 30 secondes. Le back-office peut afficher des milliers de chambres ; un rack doit répondre en
< 100 ms même sous charge. Le frontend offline-first re-synchronise via PowerSync, mais le
back-office (online) doit servir vite.

Le stack est verrouillé par ADR-0001 : **Redis 7+** est le bus cache/queue/broadcast. Aucune
décision écrite n'existe sur :

- la **granularité** des clés (par tenant ? par utilisateur ? par groupe ? par département ?) ;
- la **durée de vie** par défaut (TTL, sliding, ou infini avec invalidation explicite) ;
- le **mécanisme d'invalidation** (tags Redis, prefix, ou effacement explicite) ;
- la **gestion des valeurs chaudes** (currency rates, exchange rates, policies de tax) ;
- le **comportement en cas de cache miss** pendant une indisponibilité Redis (fail-open vs fail-closed).

Observations issues de l'audit :

- Les actions des modules livrés émettent des `DomainEvent` (`RoomStatusChanged`,
  `ConfigurationChanged`, `EstablishmentCreated`, etc.) — l'invalidation **pourrait** être
  branchée comme listener.
- Aucune `Cache::remember(...)` n'a encore été écrite dans le code livré (modules Phase 0). Donc
  on pose les règles **avant** que la dette s'installe.
- L'ORM Eloquent dispose d'un système d'event natif (`saved`, `updated`, `deleted`) qui pourrait
  être tentant — mais ça couple le cache au cycle de vie de l'ORM et ignore les mutations
  hors-ORM (PowerSync sync, jobs, scripts de migration).

## Decision

### 1. Driver

- `CACHE_STORE=redis` en production et staging.
- `CACHE_STORE=array` en test (déjà câblé dans `phpunit.xml`).
- `CACHE_STORE=file` interdit en prod (lent, non partageable entre workers).
- Connexion Redis dédiée pour le cache (`config/database.php` → `redis.cache`), séparée de la
  connexion `default` (qui sert aux queues + broadcasting). Permet de mettre le cache sur un
  cluster read replica plus tard.

### 2. Granularité des clés

Format obligatoire : `erp:{tenant}:{scope}:{key}` — où `{tenant}` est l'`establishment_id`
(v7, 36 chars), `{scope}` est le sous-domaine (`rooms`, `rate_periods`, `policies`, `dashboard`),
`{key}` est l'identifiant logique.

Exemples :

- `erp:01HXY...:rooms:list?floor=3&status=VACANT_CLEAN` (pagination cursorisée).
- `erp:01HXY...:rooms:101:rack` (room individuelle + status).
- `erp:01HXY...:rate_periods:active` (la liste des rate periods en vigueur aujourd'hui).
- `erp:01HXY...:dashboard:kpi:daily` (snapshot calculé).

Préfixe global `erp:` = namespace pour pouvoir tout invalider par pattern
(`SCAN MATCH erp:01HXY...:*` lors d'un `TerminalRevoked`).

### 3. TTL par défaut

| Type de donnée | TTL | Justification |
|---|---|---|
| Listes paginées (rack, search) | **15 s** | Refresh acceptable ; moins de hits MySQL |
| Données chaudes (currency rates, exchange rates) | **5 min** | Les sources externes sont lentes ; pas besoin d'une exactitude seconde |
| Snapshots calculés (KPIs journaliers) | **5 min** | Idem ; recalcul différé acceptable |
| Permissions utilisateur / rôle | **10 min** | Changements rares ; aligné sur la session Sanctum |
| Configuration par tenant (taxes actives, rate periods) | **5 min** | Change peu ; doit être invalidated sur `ConfigurationChanged` |
| Identifiants d'établissements actifs (lookups) | **1 h** | Quasi-statique ; invalidé sur `EstablishmentActivated` |
| Données terminales (capabilities, version app) | **30 min** | Change à l'enroll/revoke |
| Tokens / secrets d'intégration chiffrés | **PAS de cache** | Toujours lu from DB ; secret ≠ data chaude |

### 4. Tags Redis pour invalidation par event

Chaque `Cache::tags([...])->put(...)` est taggué avec un ou plusieurs **groupes d'invalidation** :

```php
Cache::tags([
    "tenant:{$establishmentId}",     // tout ce qui touche ce tenant
    "entity:rooms:{$roomId}",         // une entité précise
    "scope:rooms:list",               // toutes les listes de rooms
    "scope:dashboard",                // tous les dashboards
])->put("erp:...:rooms:list", $data, 15);
```

L'invalidation est déclenchée par **listener de DomainEvent** (pas par Eloquent observer — voir
§6). Exemples :

- `RoomStatusChanged` → `Cache::tags(["tenant:{$eid}", "scope:rooms:list", "scope:dashboard"])->flush()`.
- `ConfigurationChanged` (action `tax.*` ou `rate_period.*`) → `Cache::tags(["tenant:{$eid}", "scope:rate_periods", "scope:taxes"])->flush()`.
- `TerminalRevoked` → `Cache::tags(["tenant:{$eid}", "entity:terminal:{$tid}"])->flush()` + drop bucket PowerSync.
- `IntegrationConnected` / `IntegrationFailed` → `Cache::tags(["tenant:{$eid}", "entity:integration:{$iid}"])->flush()`.

### 5. Convention de wrapping via un Repository

Pas d'appel direct à `Cache::get()` / `Cache::put()` depuis un contrôleur ou une Action. On passe
par un **CacheRepository par bounded context** :

```php
final class RoomCacheRepository {
    public function rememberList(array $filters, Closure $resolver): Collection { ... }
    public function rememberRack(string $building, Closure $resolver): Collection { ... }
    public function invalidate(Establishment|string $tenant, ?string $roomId = null): void { ... }
}
```

Injecté dans les Actions / Controllers via le container. Avantages :

- Testable (on mock le repository, pas Redis).
- Permet de switcher de driver sans toucher au code métier.
- Centralise les tags et TTL.

### 6. Invalidation — DomainEvent listener, pas Eloquent observer

Les listeners `InvalidateCacheOnXxx` sont dans `app/Support/Cache/Listeners/`, **tous** marqués
`ShouldQueue` (même pour les invalidations simples, pour ne pas coupler la latence du cache à
la latence de la requête HTTP). Implémentés comme `final class Xxx implements ShouldQueue`.

`Eloquent saved/updated/deleted` n'est **pas** utilisé pour l'invalidation. Raisons :

- Cache miss / Redis down : on ne veut pas qu'un save qui réussit silencieusement fasse
  diverger le cache.
- Les mutations qui ne passent pas par Eloquent (sync PowerSync via SQL brut, jobs, scripts de
  migration) doivent aussi invalider.
- Le coupling event → listener est testable en isolation, pas l'observer.

### 7. Fail-open sur indisponibilité Redis

Si Redis est down, le `CacheRepository` lève une `CacheUnavailableException` ; le décorateur
`SafeCacheRepository` l'attrape, log en `warning`, et **appelle directement le resolver**. On
n'utilise **jamais** un cache stale pour servir une donnée d'autorisation (RBAC, permissions) :
dans ce cas, on lève une 503. C'est l'unique exception fail-closed.

### 8. Cache warming

- Sur boot du worker Horizon ou du process API, on **n'effectue pas** de warming global.
- Les clés chaudes (currency rates, exchange rates) sont rafraîchies par un job schedule
  (`app/Console/Commands/RefreshCurrencyRatesCommand`) toutes les 5 minutes.
- Le warming ciblé après invalidation est possible via un listener dédié si nécessaire
  (ex. après `ConfigurationChanged` sur les rate periods, on pré-calcule les 30 prochains
  jours).

### 9. Métriques

- Compteur `cache.hit` / `cache.miss` par scope (Prometheus, voir ADR-0012).
- Compteur `cache.invalidated` par type d'event.
- Latence p95 de `Cache::remember()` (un cache hit ne doit pas dépasser 2 ms).

## Consequences

### Positives

- Invalidation pilotée par les events métier — donc alignée sur le contrat ADR-0002 (multi-tenant)
  et ADR-0006 (notification dispatcher).
- Convention `CacheRepository` rend le code testable sans toucher Redis.
- Tags Redis permettent une invalidation chirurgicale sans `SCAN` complet.
- Le fail-open préserve la disponibilité aux dépens de la perf, ce qui est le bon trade-off
  pour un ERP où on préfère 200 ms de plus à une 503.

### Negatives

- Plus de code à écrire (1 repository par bounded context).
- Risque d'invalidation oubliée : un nouveau `DomainEvent` sans listener d'invalidation laisse
  du cache stale. Mitigation : test d'arch qui vérifie qu'au moins un listener de cache existe
  pour chaque DomainEvent (cf. ADR-0008 §6).
- Redis devient un point de panne (mitigé par le fail-open).

### Follow-ups

- ADR-0009-bis (futur) : stratégie de cache HTTP (`Cache-Control`, ETag, `stale-while-revalidate`)
  pour les ressources statiques et les listes paginées côté Next.js.
- Mettre en place un dashboard Grafana des hit/miss par scope (Phase 6 BI).
