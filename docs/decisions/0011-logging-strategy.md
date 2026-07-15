# ADR-0011 — Stratégie de logging (JSON structuré + correlation ID + Sentry)

- **Status** : Accepted
- **Date** : 2026-07-13
- **Deciders** : Architecte
- **Related** : ADR-0007 (audit log), ADR-0010 (jobs), ADR-0012 (monitoring),
  AGENTS.md §"Observability by Design"

## Context

L'ERP doit être **débuggable en production** sans avoir à reproduire le bug. Les prérequis :

- Toute ligne de log doit pouvoir être **reliée à un utilisateur, un terminal, un
  établissement, et une requête** (correlation).
- Un incident doit être **alerte** avant que le client ne le signale.
- Les logs sont **structurés** (JSON), pas du texte libre, pour être queryable par
  l'observabilité (Loki, ELK, Sentry, Grafana).
- Les **données sensibles** (RGPD) ne doivent jamais se retrouver dans un log :
  passwords, tokens, clés d'API, documents d'identité.

L'AGENTS.md §"Observability by Design" impose déjà que les logs incluent
`establishment_id` et `terminal_id`. Mais le code livré ne configure pas de channel
spécifique, ne masque pas les secrets, et le `Log::shareContext(['request_id' => ...])`
du middleware `SetRequestContext` est la **seule** instrumentation existante.

Observations issues de l'audit :

- Aucun `config/logging.php` n'a été vu (mais il est probablement généré par défaut Laravel).
- `Sentry` n'est pas dans `composer.json` malgré l'AGENTS.md qui en fait une obligation.
- Le middleware `SetRequestContext` partage un `request_id` mais pas
  `establishment_id` ni `terminal_id` dans le context Monolog.
- Les `DomainEvent` portent un `establishmentId` mais les listeners n'enrichissent
  **pas** le contexte de log.

## Decision

### 1. Format

- **JSON strict** en production et staging (parsable par Loki/ELK).
- `Monolog\Formatter\JsonFormatter` avec `batchMode = JsonFormatter::BATCH_MODE_NEWLINES`
  (une ligne JSON par entrée, NDJSON).
- En dev : format `LineFormatter` coloré pour la lisibilité.
- En test : channel `null` (silencieux) sauf si le test demande explicitement
  `Log::shouldReceive(...)`.

### 2. Channels (config/logging.php)

| Channel | Driver | Usage | Retention |
|---|---|---|---|
| `stack` | stack | channel par défaut — `request + deprecations` | — |
| `request` | monolog → daily | toutes les requêtes HTTP (info+) | 14 j |
| `domain` | monolog → daily | événements métier (RoomStatusChanged, etc.) | 30 j |
| `security` | monolog → daily | auth, RBAC, RGPD, révocation token | 90 j |
| `integrations` | monolog → daily | appels Stripe, Salto, etc. | 14 j |
| `jobs` | monolog → daily | lifecycle des jobs, retries, DLQ | 14 j |
| `audit` | monolog → daily | mirror de la table `audit_logs` (cf. ADR-0007) | identique à `audit_logs.retention_months` |
| `sentry` | sentry | erreurs + exceptions + breadcrumb | Sentry-managed |
| `stderr` | monolog → error_log | container/12-factor logs | ephemeral |

Convention de routage : une classe qui log utilise le channel explicite via
`Log::channel('domain')->info(...)`. Les facades `Log::info(...)` vont sur le
channel `request` par défaut (info+).

### 3. Contexte global (MDC)

À chaque requête HTTP, un service `LogContextBinder` injecte dans Monolog :

- `request_id` (déjà fait par `SetRequestContext`) — UUID v7, exposé en `X-Request-Id`.
- `establishment_id` — résolu par le `ScopeToCurrentEstablishment`.
- `terminal_id` — id du terminal si token Sanctum est un terminal token.
- `user_id` — id de l'utilisateur authentifié.
- `route` — `METHOD path` (ex. `POST /api/v1/rooms/{id}/status`).
- `app_version` — `APP_VERSION` du `.env` (git SHA court).
- `env` — `production` / `staging` / `local`.

Ces valeurs sont propagées dans :

- Tous les logs de la requête (via `Log::withContext([...])`).
- Les headers sortants : `X-Request-Id`, `X-Establishment-Id`.
- Les jobs dispatched dans la même requête (via `BaseJob::__construct` qui snapshot
  le context Monolog et le restaure en début de `handle()`).
- Les events broadcastés (champ `_meta` du payload Reverb).

### 4. Niveaux de log

| Niveau | Exemples | Routing |
|---|---|---|
| `emergency` | DB inaccessible, Redis cluster down | `sentry` + pager |
| `alert` | Paiement bloqué > 5 min, échec récurrent Stripe | `sentry` + SMS on-call |
| `critical` | Bug applicatif non-récupérable (perte de données) | `sentry` |
| `error` | Exception non gérée, job failed | `sentry` + channel `request` |
| `warning` | RLS bypass utilisé, idempotency hit, cache unavailable | `security` + `sentry` breadcrumb |
| `notice` | ConfigurationChanged, audit event | `domain` |
| `info` | "Room 101 status changed", "user logged in" | `request` / `domain` |
| `debug` | Détails de calcul, traces de sync | `request` (désactivé en prod) |

### 5. Masquage des secrets

Un `Monolog\Processor\PsrLogMessageProcessor` + un `SecretsRedactorProcessor` custom
filtrent les champs sensibles **avant** écriture :

- `password`, `passwd`, `pwd`, `secret`, `api_key`, `token`, `authorization`,
  `bearer`, `cookie`, `set-cookie`, `private_key`, `iban`, `card_number`,
  `cvv`, `siret`, `tax_id` (sauf en mode dev sur l'utilisateur courant) — toutes
  les valeurs sont remplacées par `***REDACTED***`.
- Les requêtes SQL sont loggées via le `Debugbar` ou un channel dédié `sql_trace`
  (activé uniquement via `LOG_SQL=true` en local/staging). Les `?` placeholders
  sont bindés mais les valeurs ne sont **pas** sérialisées.

### 6. Sentry

- Package : `sentry/sentry-laravel` (à ajouter au `composer.json`).
- Configuration :
  - `SENTRY_DSN` (env var, jamais commitée).
  - `SENTRY_ENVIRONMENT=production` / `staging`.
  - `SENTRY_TRACES_SAMPLE_RATE=0.1` (10 % des transactions, ajustable).
  - `SENTRY_PROFILES_SAMPLE_RATE=0.05`.
  - `SENTRY_SEND_DEFAULT_PII=false` (jamais d'IP, email, username dans Sentry —
    on ne veut pas payer pour du RGPD).
- Le context Monolog est **automatiquement** attaché à l'event Sentry (via le
  processor Sentry de Monolog).
- `beforeSend` callback : on retire `request.body`, `password`, `cookies`,
  `authorization` du payload final (double sécurité).

### 7. Audit log ↔ application log — séparation stricte

- La table `audit_logs` (ADR-0007) reste **distincte** des logs JSON. C'est une
  donnée métier, requêtable par l'UI, jamais purgée avant la rétention légale.
- Les canaux `audit` et `security` (logs JSON) sont un **miroir** pour l'observabilité
  mais ne sont **pas** la source de vérité.
- Une même action (ex. `UserAuthenticated`) écrit **deux entrées** : une dans
  `audit_logs` (ligne 1, immuable, avec contexte RLS) et une dans
  `Log::channel('security')->info(...)` (ligne JSON, pour Sentry/Grafana).

### 8. Jobs et logs

- Le `BaseJob` (cf. ADR-0010) snapshot le context Monolog avant le dispatch
  et le restaure dans `handle()`.
- Chaque job log :
  - `started` (info) avec `job_id`, `job_class`, `establishment_id`, `attempt`.
  - `completed` (info) avec `duration_ms`, `memory_mb`.
  - `failed` (error) avec `error_class`, `error_message`, `trace_excerpt`,
    `attempt`, `max_tries`.
  - `retrying` (warning) avec le `next_backoff` calculé.
- La DLQ (cf. ADR-0010 §3) log un `error` final avec `dlq=true`.

### 9. Requêtes SQL lentes

- Un `Database\QueryLogger` capture toute requête > 500 ms et log en
  `Log::channel('request')->warning('slow_query', [...])`.
- Un `QueryExceptionsLogger` log toute exception SQL en `error` avec le SQL
  bindé (valeurs masquées pour les colonnes sensibles).

### 10. Tests

- `Tests\Feature\LoggingTest` vérifie :
  1. Une requête HTTP produit au moins 1 entrée `request` avec `request_id`,
     `establishment_id`, `user_id` dans le context.
  2. Un job dispatché produit un `started` puis un `completed` avec le **même**
     `request_id` que le job appelant.
  3. Un secret dans un payload (`password=...`) n'apparaît jamais dans le JSON
     sérialisé.
  4. Une exception remonte à Sentry avec le context attendu.
- `Log::fake()` est utilisé pour les tests unitaires (ne pas spammer la console).

## Consequences

### Positives

- Tout log est queryable, corrélé, et conforme RGPD.
- Le couple `audit_logs` (immuable) + `security` channel (miroir) couvre à la
  fois le besoin de preuve légale et le besoin ops.
- Sentry reçoit uniquement les erreurs + context, pas les PII : le coût est
  prévisible et conforme.

### Negatives

- L'enrichissement du context (log binding) a un coût CPU par requête (≈ 0.1 ms).
- Le redactor de secrets est une pièce critique — un oubli = fuite. Mitigation :
  la liste est exhaustive (allowlist) et un test d'arch vérifie qu'aucun appel
  à `Log::info($request->all())` n'existe dans le code.
- Le volume de logs JSON en prod est significatif : un hôtel actif peut produire
  5-10 MB/jour. La retention daily file est de 14 j, donc 70-140 MB/hôtel
  rémanent. À provisionner dans le capacity plan.

### Follow-ups

- ADR-0011-bis (Phase 6) : ajouter OpenTelemetry trace export en plus de Sentry
  (cf. ADR-0012) pour avoir des traces distribuées.
- Capacité ops : dimensionner le volume de logs dès le Phase 0, mettre en place
  la rotation daily et un job de purge des fichiers > 14 j.
