# Sprint D2 — Observabilité

> **Phase** : D (Transversal)
> **Effort** : 5 jours-homme
> **Dépendances** : A ✅
> **Status** : ⬜ Pending

## Objectif

Mettre en place l'observabilité bout-en-bout : Sentry backend + frontend, correlation ID propagation, structured logs.

À l'issue : toute erreur backend ou frontend est trackée dans Sentry avec contexte complet (utilisateur, establishment, terminal, correlation ID).

## Tâches

### D2.1 — Sentry backend (1.5 h)

```bash
cd hotel-erp-api
composer require sentry/sentry-laravel
```

Configuration `.env` :
```
SENTRY_LARAVEL_DSN=https://...@sentry.io/...
SENTRY_TRACES_SAMPLE_RATE=0.1
SENTRY_PROFILES_SAMPLE_RATE=0.1
```

Personnaliser le scope :
- `user.id`, `user.email`
- `establishment.id`, `establishment.name`
- `terminal.id`
- `correlation_id` (depuis `X-Request-Id`)

### D2.2 — Sentry frontend (1 h)

```bash
cd hotel-erp-web/apps/app
pnpm add @sentry/nextjs
```

Configuration :
- `sentry.client.config.ts` (browser)
- `sentry.server.config.ts` (SSR)
- `sentry.edge.config.ts` (middleware/edge)

Ajouter dans `next.config.mjs` le `withSentryConfig`.

### D2.3 — Correlation ID (1 h)

Middleware Laravel `CorrelationIdMiddleware` :
```php
public function handle(Request $request, Closure $next): Response
{
    $correlationId = $request->header('X-Request-Id') ?? (string) Str::uuid();
    $request->headers->set('X-Request-Id', $correlationId);
    Log::withContext(['correlation_id' => $correlationId]);
    $response = $next($request);
    $response->headers->set('X-Request-Id', $correlationId);
    return $response;
}
```

Côté Next.js : hook `useCorrelationId()` qui lit `X-Request-Id` de la réponse et le stocke en context React. Toutes les requêtes suivantes l'envoient.

### D2.4 — Structured logs (1 h)

Backend : `config/logging.php` configuré pour JSON en prod :
```php
'production' => [
    'driver' => 'daily',
    'handler' => Monolog\Handler\RotatingFileHandler::class,
    'formatter' => Monolog\Formatter\JsonFormatter::class,
    'path' => storage_path('logs/laravel.log'),
],
```

Tous les logs incluent : `correlation_id`, `establishment_id`, `terminal_id`, `user_id`, `request_path`, `method`.

### D2.5 — Tests + dashboards (0.5 h)

Test : générer une erreur, vérifier qu'elle arrive dans Sentry avec le bon contexte.

Documentation : dashboard Grafana (optionnel) avec métriques Redis + Postgres.

## Critère d'acceptation

- ✅ Sentry backend tracke toutes les exceptions avec contexte
- ✅ Sentry frontend tracke toutes les erreurs browser
- ✅ Correlation ID propagé end-to-end (Laravel → Next.js → Sentry)
- ✅ Logs structurés JSON avec contexte
- ✅ 0 régression