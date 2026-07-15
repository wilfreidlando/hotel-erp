# ADR-0012 — Stratégie de monitoring (Sentry + Prometheus + OpenTelemetry-ready)

- **Status** : Accepted
- **Date** : 2026-07-13
- **Deciders** : Architecte
- **Related** : ADR-0009 (cache), ADR-0010 (jobs), ADR-0011 (logging),
  AGENTS.md §"Tech stack" / "Observability by Design"

## Context

L'ERP doit être observable sur trois axes :

1. **Erreurs applicatives** : exceptions, jobs failed, intégrations en panne, RBAC refus.
2. **Métriques de performance** : latence HTTP, latence MySQL, hit ratio cache, queue depth,
   latence PowerSync, taille des batchs de sync.
3. **Santé métier** : nombre de réservations/h, taux d'occupations, taux d'échec paiement,
   taux de sync conflictuel.

L'AGENTS.md §"Tech stack" mentionne "Sentry + Laravel Telescope (dev)". Aucune décision écrite
n'existe sur :

- Le **partage** entre Sentry (erreurs), Prometheus (métriques), et un éventuel
  backend de tracing (OpenTelemetry / Jaeger / Tempo).
- Les **SLOs** cibles (latence p95, taux d'erreur, disponibilité).
- Le **coût** (Sentry a un quota ; Prometheus self-hosted a un coût ops).
- La **corrélation** entre les trois piliers (un event Sentry pointe vers un span,
  un span pointe vers une trace, une trace agrège des métriques).

Observations issues de l'audit :

- `Sentry`, `Horizon`, `OpenTelemetry`, `Prometheus` ne sont **pas** dans `composer.json`.
- Aucune instrumentation de métriques n'est présente.
- Aucun dashboard n'est documenté.

## Decision

### 1. Trois piliers, un but commun

| Pilier | Outil | Quoi | Granularité |
|---|---|---|---|
| **Erreurs** | Sentry | exceptions, jobs failed, custom events | par event |
| **Métriques** | Prometheus (self-hosted) + Grafana | compteurs, jauges, histogrammes | 15 s |
| **Traces** | OpenTelemetry → Sentry (Phase 1), Tempo (Phase 6+) | spans, dépendances | par requête |

Sentry est **uniquement** utilisé pour les erreurs (pas pour le tracing) en Phase 0-5.
Le tracing OpenTelemetry est **exporté** vers Sentry comme breadcrumbs (en attendant
un backend de traces distribué en Phase 6).

### 2. Sentry — erreurs et APM minimal

Cf. ADR-0011 §6 pour la config de base. Complément monitoring :

- **Custom events** : on envoie à Sentry les événements métier critiques :
  - `payment.failed`, `payment.retried`, `payment.lost_to_dlq`.
  - `sync.conflict_resolved`, `sync.batch_too_large`.
  - `rls.bypass` (warning — usage de `withoutTenancy()` par du code non-admin).
  - `powersync.token_revoked`.
- **Release tracking** : chaque déploiement tag un `release` Sentry
  (via `SENTRY_RELEASE=$GITHUB_SHA` dans le workflow CI).
- **Source maps** : on upload les source maps JS côté Next.js et les source maps
  PHP (via `sentry/sentry-laravel` + `sentry-cli`).

### 3. Prometheus — métriques

Package : `promphp/prometheus_client_php` (à ajouter). Exposition via un endpoint
`/metrics` (Laravel route) qui :

- Refuse l'accès hors réseau interne (firewall / IP allowlist).
- Répond en text/plain format Prometheus.

#### Compteurs et jauges obligatoires

| Nom | Type | Labels | Source |
|---|---|---|---|
| `http_requests_total` | counter | method, route, status | middleware `InstrumentHttpRequests` |
| `http_request_duration_seconds` | histogram | method, route, status | idem |
| `db_query_duration_seconds` | histogram | connection, query_type | `QueryLogger` (cf. ADR-0011 §9) |
| `cache_hits_total` / `cache_misses_total` | counter | scope | `CacheRepository` (cf. ADR-0009 §9) |
| `jobs_dispatched_total` | counter | queue, job_class | `BaseJob::dispatch()` |
| `jobs_completed_total` | counter | queue, job_class, outcome | `BaseJob::handle()` |
| `jobs_retried_total` | counter | queue, job_class | listener `JobRetrying` |
| `jobs_dlq_total` | counter | queue, job_class | listener `JobFailed` |
| `rls_bypass_total` | counter | reason, actor_id | `BelongsToTenant::tenancyDisabled()` |
| `sync_rows_total` | counter | table, direction, outcome | `SyncController` |
| `sync_conflicts_total` | counter | table, resolution | `SyncController` (LWW / merge) |
| `integrations_active` | gauge | type | heartbeat toutes les 60 s |
| `integrations_failed_total` | counter | type, http_code | `LogIncidentAction` |
| `policies_blocked_total` | counter | policy, ability | `Policy::deny()` |

#### Cardinalité

- Pas de label `user_id` ou `establishment_id` (cardinalité explosive, PII).
- Labels bornés : status ∈ {200, 201, 204, 400, 401, 403, 404, 409, 422, 500, 503},
  method ∈ {GET, POST, PATCH, DELETE}, route = route Laravel **normalisée**
  (jamais avec UUID dans le path).

### 4. SLOs cibles (Phase 0 → 5)

| Métrique | Cible | Burn-rate alert |
|---|---|---|
| Disponibilité `/api/v1/*` | 99.5 % (Phase 0) → 99.9 % (Phase 5) | 2 % de burn sur 1 h → page |
| Latence p95 `/api/v1/rooms*` | < 200 ms (Phase 0) → < 100 ms (Phase 5) | p95 > 500 ms pendant 10 min |
| Taux d'erreur 5xx | < 0.5 % | > 1 % pendant 5 min → page |
| Taux de DLQ jobs `critical` | < 0.1 % par jour | > 0.5 % par jour |
| Hit ratio cache | > 60 % sur les scopes chauds | < 40 % pendant 1 h |
| p95 sync batch PowerSync | < 2 s par batch de 100 rows | > 5 s pendant 15 min |

Alertes : `prometheus` + `alertmanager` → webhook PagerDuty (Phase 5+) ou
simple email en Phase 0-1.

### 5. Health checks

- `/api/v1/health` (déjà câblé) → réponse JSON `{ "data": { "status": "ok" } }`
  + vérification DB + Redis.
- `/api/v1/health/ready` → readiness probe (k8s) : OK si DB + Redis + Horizon
  supervisor healthy.
- `/api/v1/health/live` → liveness probe (k8s) : toujours OK (le process
  répond). L'échec signifie "tue le pod et redémarre".

### 6. Dashboards Grafana

- **Ops Overview** : HTTP req/s par status, latence p50/p95/p99 par route,
  top 10 routes les plus lentes, jobs en cours / dead, hit ratio cache.
- **Multi-tenant health** : nombre d'établissements actifs, requêtes/s par
  scope d'event, sync rows/s par table.
- **Integration health** : up/down par intégration, temps de réponse moyen,
  erreurs par type.
- **Business KPIs** (Phase 6+) : nombre de réservations, taux d'occupations,
  revenue, conversion — alimentés par les events `RoomStatusChanged`,
  `ReservationCreated`, `PaymentReceived`.

### 7. OpenTelemetry — Phase 1+

- L'API émet des spans OTLP vers un collector (self-hosted en Phase 6+).
- En Phase 1, on **n'active que** l'auto-instrumentation Laravel (HTTP, DB,
  Redis) via `open-telemetry/opentelemetry-auto-laravel`.
- Pas d'export OTLP en Phase 0 — les spans sont des breadcrumbs Sentry
  (limite de la version gratuite).
- L'instrumentation manuelle (span autour d'un appel tierce, span sur une
  étape de workflow) est faite par les Actions qui en ont besoin (pas
  systématiquement).

### 8. Tests de monitoring

- `Tests\Feature\Monitoring\MetricsTest` :
  1. `GET /metrics` retourne un payload text/plain avec les compteurs
     attendus, **et refuse les requêtes non autorisées**.
  2. Un hit de cache incrémente `cache_hits_total`.
  3. Un job failed incrémente `jobs_dlq_total`.
  4. Une requête 401 incrémente `http_requests_total{status="401"}`.
- Pas de test d'intégration Prometheus — c'est testé par l'observabilité elle-même.

### 9. Capacity planning

- Cardinalité totale estimée : ~50 séries temporelles par route × 30 routes
  = 1 500 séries. Multiplié par les labels de scope (cache, jobs, etc.) =
  ~5 000 séries. Largement en-dessous de la limite Prometheus d'1 M de séries
  pour un node simple.
- Retention Prometheus : 30 j en local (storage 50 GB pour 5 000 séries ×
  15 s scrape), 1 an en Thanos/Cortex (Phase 6+).

## Consequences

### Positives

- Trois piliers découplés : si Sentry tombe, on a les métriques et vice-versa.
- Les SLOs sont chiffrés et alertés, pas subjectifs.
- Le coût est prévisible (Prometheus self-hosted ≈ 0 €/mois, Sentry ≈ 26 €/mois
  pour le tier Developer).

### Negatives

- L'instrumentation Prometheus ajoute un overhead mesurable (~0.3 ms par requête
  HTTP pour incrémenter le compteur). Mitigation : on agrège côté client
  (`registerCounter` avec un buffer en mémoire flushé toutes les 5 s).
- Le dashboard Grafana demande du contenu à rédiger par un ops (1-2 j).
- OpenTelemetry est une techno en évolution rapide : rester sur une version
  pinned pour éviter la drift.

### Follow-ups

- Phase 6 : introduire Tempo (ou Jaeger) pour le tracing distribué full-stack
  (incluant le frontend Next.js).
- Phase 7 : k6 / Locust pour les load tests, avec un profil SLO par endpoint
  critique.
- Évaluer `spatie/laravel-prometheus` (plus simple que `promphp/`) si on
  rencontre des problèmes avec l'auto-instrumentation.

## Notes pour l'implémentation immédiate

Packages à ajouter au `composer.json` (cf. AGENTS.md §"Tech stack" qui en fait
l'obligation, mais qui ne sont pas encore présents) :

```json
"sentry/sentry-laravel": "^4.0",
"laravel/horizon": "^5.0",
"promphp/prometheus_client_php": "^2.0",
"open-telemetry/opentelemetry-auto-laravel": "^1.0"
```

(À splitter en `require` pour Sentry/Horizon et `require-dev` pour les outils
de mesure locale, selon les choix finaux de l'équipe ops.)
