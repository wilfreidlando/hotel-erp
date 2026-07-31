# ADR-0022 — Audit Log Append-Only + Correlation IDs propagation

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead, Lead dev backend
- **Supersède** : partielle (synthèse avec ADR-0007)

## Contexte

ADR-0007 documente l'`audit_logs` : table append-only, partitionnée mensuellement, `UPDATE` et `DELETE` révoqués au niveau du rôle DB, observée par un `AuditTrailEntry` (avant fixé en Sprint 0.5).

Cette ADR-0022 étend la notion :

1. **Corrélation bout-en-bout** : un `X-Request-Id` (UUID) doit se propager du navigateur → middleware Laravel → Action → Event → Listener → Sentry → logs. Sans corrélation, debug d'une erreur multi-service est impossible.
2. **Conventions de log** : tous les logs incluent `correlation_id`, `establishment_id`, `terminal_id`, `user_id`, `request_path`. Sans contexte, un log `"Payment recorded"` ne sert à rien.
3. **Périmètre de l'audit log** : aujourd'hui 60+ models observés (cf. `app/Providers/DomainServiceProvider.php:130-202`). Cette ADR explicite les invariants.

## Décision

### 1. Correlation ID middleware

```php
// app/Http/Middleware/CorrelationIdMiddleware.php
public function handle(Request $request, Closure $next): Response
{
    $cid = $request->header('X-Request-Id') ?? (string) Str::uuid();
    $request->headers->set('X-Request-Id', $cid);
    Log::withContext(['correlation_id' => $cid]);
    $response = $next($request);
    $response->headers->set('X-Request-Id', $cid);
    return $response;
}
```

Le `X-Request-Id` est **toujours** dans la réponse (ADR-0005 §envelope l'inclut aussi dans `meta.request_id`).

### 2. Côté frontend

Un hook React `useCorrelationId()` lit `X-Request-Id` de la dernière réponse API et le stocke en context. Toutes les requêtes suivantes l'envoient en header.

```typescript
// apps/app/src/application/network/correlation-id.ts
const useCorrelationId = (): string => {
  const [cid, setCid] = useState<string>(initialCid);
  useEffect(() => {
    const handler = (event: CustomEvent<string>) => setCid(event.detail);
    window.addEventListener('hotel-erp:correlation-id', handler);
    return () => window.removeEventListener('hotel-erp:correlation-id', handler);
  }, []);
  return cid;
};
```

Le `http-client` ajoute automatiquement le header à chaque requête.

### 3. Logs structurés JSON

Tous les logs Laravel utilisent `JsonFormatter` :

```php
// config/logging.php
'production' => [
    'driver' => 'daily',
    'handler' => Monolog\Handler\RotatingFileHandler::class,
    'formatter' => Monolog\Formatter\JsonFormatter::class,
    'path' => storage_path('logs/laravel.log'),
],
```

Chaque entrée de log :

```json
{
  "timestamp": "2026-07-30T10:42:13.512Z",
  "level": "info",
  "message": "Reservation created",
  "context": {
    "correlation_id": "01HXY...ULID",
    "establishment_id": "...",
    "terminal_id": null,
    "user_id": "...",
    "request_path": "/api/v1/reservations",
    "method": "POST",
    "actor_role": "manager",
    "reservation_id": "..."
  }
}
```

### 4. Audit log invariants

- **Append-only** : `REVOKE UPDATE, DELETE ON audit_logs FROM hotel_erp_app_role`.
- **Partitionnement mensuel** : `PARTITION BY RANGE (occurred_at)`.
- **Rétention** : configurable via `Configuration/policies/audit.retention_months` (default 84 mois / 7 ans, conforme aux obligations comptables françaises).
- **Trigger capture** : `AuditTrailEntry` Observer enregistre (user, terminal, action, timestamp, old_values, new_values) pour 60+ models.
- **UI viewer** : `GET /api/v1/audit-logs` paginé, scoped par `X-Establishment-Id`. UI à `/platform/audit-logs` (cf. ADR-0026).

### 5. Sentry correlation

Sentry est configuré pour ajouter `correlation_id` comme tag sur chaque event :

```php
// config/sentry.php
'before_send' => function (Event $event, ?EventHint $hint) {
    $event->setTag('correlation_id', Log::context()['correlation_id'] ?? 'unknown');
    return $event;
},
```

Côté Next.js : `@sentry/nextjs` lit le header `X-Request-Id` et l'ajoute comme `transaction.tag`.

## Conséquences

### Positives

- ✅ Debugging trivial : un `correlation_id` permet de retrouver tous les logs/métriques/events d'une requête.
- ✅ Conformité RGPD (cf. ADR-0007 et Sprint D3) : audit log immutable + rétention configurable.
- ✅ Sécurité : trace de toute action sensible, même offline (sync PowerSync preserve le `terminal_id`).

### Négatives (assumées)

- ⚠️ Coût : `audit_logs` grossit vite. Partitionnement + rétention automatique indispensables.
- ⚠️ Performance : observer Eloquent sur 60+ models ajoute un overhead ~5 %. Acceptable.

## Alternatives considérées

- **ELK + Datadog** (rejetée) : trop cher pour V1, déferré Phase 2+ (cf. Sprint D2 Sentry).
- **Logging custom structuré maison** (rejetée) : reinventer la wheel.

## Liens

- ADR-0005 (API response format — `meta.request_id`)
- ADR-0007 (audit log append-only — base)
- ADR-0026 (audit log viewer)
- `app/Support/Audit/AuditTrailEntry.php`
- `app/Providers/DomainServiceProvider.php:130-202` (60+ models observés)
- `database/migrations/2026_07_12_000001_create_audit_logs_table.php`