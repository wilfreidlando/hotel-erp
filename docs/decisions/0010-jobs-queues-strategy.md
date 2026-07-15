# ADR-0010 — Stratégie de jobs et queues (Horizon + retry exponentiel + dead letter)

- **Status** : Accepted
- **Date** : 2026-07-13
- **Deciders** : Architecte
- **Related** : ADR-0006 (notification dispatcher), ADR-0007 (audit log), ADR-0009 (cache),
  AGENTS.md §"Tech stack"

## Context

L'ERP exécute trois familles de traitements asynchrones :

1. **Side-effects métier** déclenchés par des `DomainEvent` : envoi email/SMS, push Reverb,
   invalidation cache, recalcul KPI, intégration tierce (Stripe, Salto), indexation
   Meilisearch, génération PDF (Browsershot).
2. **Tâches planifiées** : refresh currency rates, purge audit_logs au-delà de la rétention,
   roll-up BI journalier, relance des paiements en attente, archivage des soft-deleted > 90 j.
3. **Sync offline** : upload batch PowerSync, résolution de conflits post-reconnect,
   reconstruction des folios.

Le contrat offline-first (AGENTS.md) impose que **les endpoints `/api/v1/sync/*` doivent répondre
vite** — donc **aucun travail lourd synchrone** dans le thread HTTP. Tout doit être dispatché.

Le stack est verrouillé par ADR-0001 : **Redis 7+** pour les queues, **Laravel Horizon** pour le
dashboard de supervision. Aucune décision écrite n'existe sur :

- la **topologie des queues** (combien, par criticité, par destination) ;
- la **politique de retry** (nombre, backoff, jitter) ;
- la **gestion des dead letters** (jobs en échec définitif, alerting, replay) ;
- la **sécurisation des jobs** (isolation tenant, idempotence, signature) ;
- le **comportement en cas de pic** (throttle, batching, anti-explosion).

Observations issues de l'audit :

- Le code livré n'utilise **aucun** `dispatch()` ni `Queue::push()` — la dette n'est pas encore
  installée, c'est le bon moment pour poser les règles.
- Plusieurs Actions émettent des DomainEvent (`EstablishmentCreated`, `RoomStatusChanged`,
  `IntegrationConnected`) — le code applicatif est déjà event-driven, mais aucun listener
  n'est enregistré dans un ServiceProvider.
- Le `composer.json` mentionne `predis/predis` (driver Redis), mais **ni `laravel/horizon`**,
  ni `spatie/laravel-rate-limited-jobs` ne sont présents. À ajouter.
- Le `phpunit.xml` met `QUEUE_CONNECTION=sync` (correct pour les tests) — il faut un helper
  pour fake() dans les tests.

## Decision

### 1. Topologie des queues

Quatre queues nommées, traitées par des process Horizon distincts :

| Queue | Criticité | Usage | Workers (par défaut) |
|---|---|---|---|
| `critical` | Haute | Paiements, émission de factures, génération PDF police, RGPD export | 4 |
| `default` | Normale | Notifications (email/SMS), invalidation cache, push Reverb, audit observers | 4 |
| `integrations` | Variable | Webhooks entrants, appels sortants Stripe/Salto/Channel Manager | 2 |
| `low` | Basse | BI roll-up, archivage, purges, warmup | 1 |

Règle de routage : un `Dispatchable` précise la queue via l'interface `ShouldQueue` →
`public string $queue = 'default';` ou via le trait `DispatchTo`. Les Jobs **mutatifs** (écriture
DB, paiement, facture) vont sur `critical`. Les Jobs **read-only** (calcul KPI, refresh cache) vont
sur `low`.

### 2. Politique de retry et backoff

Tous les jobs implémentent `BackoffStrategy` :

```php
public int $tries = 5;
public int $maxExceptions = 3;
public int $timeout = 120; // secondes
public bool $failOnTimeout = true;

public function backoff(): array
{
    return [10, 30, 120, 300, 900]; // 10s, 30s, 2m, 5m, 15m — exponentiel + jitter appliqué par le trait JitteredBackoff
}
```

- **Jitter** : ±20 % aléatoire appliqué via le trait `App\Support\Queue\JitteredBackoff` pour
  éviter l'effet thundering-herd sur un fournisseur tiers qui revient en ligne.
- **Exception permanente** : une exception dans la liste `App\Support\Queue\PermanentExceptions`
  (ex. `InvalidArgumentException`, `ModelNotFoundException`, RGPD opt-out) **n'est jamais
  retentée** — elle va directement en dead letter.
- **Timeout** : chaque job a un `timeout` explicite. Le worker Horizon tue le job après expiration
  et le retry avec un backoff plus long.

### 3. Dead letter queue (DLQ)

Quand un job a épuisé ses `tries` (ou a levé une `PermanentException`), il est :

1. Sérialisé dans la table `failed_jobs` (Laravel) **avec le contexte complet** :
   `establishment_id`, `actor_id`, `original_job_class`, `original_queue`, `last_error`,
   `original_payload` (tronqué à 64 KB).
2. Routé vers une queue dédiée `failed-jobs-watcher` qui ne fait **rien** (worker=0), juste
   pour la traçabilité Redis.
3. Notifié à l'équipe via `Notification` (mail + Sentry, voir ADR-0011/0012).

Un job dédié `App\Jobs\ReplayFailedJob` permet de rejouer un job échoué depuis l'UI Horizon ou
un console command `php artisan queue:retry {uuid}`. La replay garde le **même** `job_id` UUID
v7 pour la traçabilité et incrémente un compteur `replay_count`.

### 4. Idempotence des jobs

- Tout job **écrit** en DB doit avoir une `idempotency_key` UUID v7 générée à la création
  (et propagée dans le payload).
- Avant d'écrire, le job appelle `IdempotencyStore::alreadyProcessed($key)` qui regarde dans
  Redis (TTL 24 h) + une table `job_idempotency` (rétention 7 j) — si vu, le job est un
  no-op silencieux.
- C'est **non-négociable** pour les jobs `critical` (paiement, facture, sync offline).

### 5. Isolation tenant dans les jobs

- Un job qui travaille sur une entité d'un tenant **doit** recevoir `establishment_id` dans
  son constructeur (pas le résoudre depuis la session HTTP).
- Le `BaseJob` (cf. §7) injecte automatiquement le `establishment_id` dans le
  `TenancyContext` au début du `handle()`, pour que les observers et Models se comportent comme
  si on était dans une requête HTTP scopée.
- Le `BaseJob` ajoute aussi `request_id` au context (hérité du `DomainEvent` déclencheur
  si le job est dispatché depuis un listener).

### 6. Sérialisation et sérialisation des modèles

- Les jobs ne **transportent jamais** un Model Eloquent entier. Ils transportent
  uniquement des UUID v7 et vont re-fetch la donnée fraîche dans le `handle()`.
- Exception : les `DomainEvent` qui implémentent `SerializesModels` (via `DomainEvent` base) —
  c'est OK parce que la sérialisation est faite par Laravel et le modèle est restauré à
  l'exécution.

### 7. BaseJob abstrait

```php
abstract class BaseJob implements ShouldQueue {
    use Queueable, Dispatchable, SerializesModels;

    public int $tries = 5;
    public int $timeout = 120;
    public string $queue = 'default';

    public function __construct(public readonly string $establishmentId, public readonly string $actorId) {}

    final public function handle(): void {
        app(TenancyContext::class)->set(establishmentId: $this->establishmentId, ...);
        $this->run();
    }

    abstract protected function run(): void;

    public function failed(Throwable $e): void {
        // log + notify sentry
    }
}
```

### 8. Horizon — configuration

- `config/horizon.php` déclare 4 supervisors (un par queue ci-dessus).
- `balanceMaxShift` à 1, `balanceCooldown` à 3 s (rebalancing rapide).
- `wait` à 3 s par défaut (latence max acceptable avant qu'un worker prenne un job sur une
  autre queue).
- `memory` à 256 MB par worker, `timeout` à 60 s.
- `silenced` : on désactive l'alerte Horizon par défaut, on la branche sur Sentry
  (voir ADR-0012).
- Le dashboard Horizon est exposé uniquement sur un sous-domaine interne
  (`horizon.<env>.hotel-erp.local`), protégé par basic-auth, jamais public.

### 9. Tests des jobs

- Tout job doit avoir un test `Tests\Unit\Queue\XxxJobTest` qui vérifie :
  1. Comportement nominal (mock des dépendances).
  2. Idempotence : appeler `handle()` deux fois ne crée pas de doublon.
  3. Échec → DLQ : forcer une exception permanente et vérifier qu'elle n'est pas retentée.
  4. Backoff : vérifier que `backoff()` retourne la séquence attendue.
- Le test **n'utilise pas** Horizon : il appelle `handle()` directement, après avoir
  configuré `Queue::fake()` ou le `TenancyContext`.

### 10. Scheduler et jobs planifiés

- Toutes les tâches planifiées sont déclarées dans `app/Console/Kernel.php` via
  `Schedule::job(new XxxJob())->hourly()` (jamais en inline closure — pour pouvoir les
  rejouer manuellement).
- Chaque job planifié a un `Schedule\` `withoutOverlapping()` + `runInBackground()` +
  `onOneServer()` (pour qu'un cron unique suffise en multi-instance).
- Les jobs planifiés critiques (RGPD purge, facturation récurente) sont monitorés
  (heartbeat dans Redis + alerte si pas exécutés depuis 2× la période).

## Consequences

### Positives

- Séparation claire **critical / default / low** = on protège les flux métier sous charge.
- Idempotence + DLQ = aucune perte de job, aucun doublon en retry.
- Horizon donne un dashboard ops sans écrire d'UI custom.
- Le `BaseJob` aligne automatiquement l'isolation tenant avec la requête HTTP d'origine,
  ce qui évite la moitié des bugs RLS en async.

### Negatives

- Coût d'implémentation initial : 4 supervisors Horizon, `BaseJob`, `IdempotencyStore`,
  `JitteredBackoff` trait. ~3-4 j de travail avant de pouvoir dispatcher le premier job.
- Le `JitteredBackoff` et la politique d'exception permanente sont des abstractions
  supplémentaires à apprendre pour les contributeurs — d'où l'importance de l'ADR.
- La table `job_idempotency` est un coût DB mineur mais réel (~10 lignes / job critique).

### Follow-ups

- ADR-0010-bis (futur) : stratégie de **batching** pour les jobs de BI et d'indexation
  (group_by establishment_id + fenêtre 5 min).
- ADR-0010-ter (Phase 5+) : circuit breaker pour les intégrations tierces (Stripe, Salto)
  avec backoff indépendant.
- Évaluer `spatie/laravel-rate-limited-jobs` pour les queues d'intégration (anti-explosion
  quand un provider revient en ligne).
