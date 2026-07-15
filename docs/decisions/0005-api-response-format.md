# Architecture Decision Record 0005 — Format de réponse API unifié + catalogue de codes d'erreur stables

- **Status**: Accepted
- **Date**: 2026-07-12
- **Deciders**: Tech Lead, backend-laravel, frontend-nextjs

## Context

Volume 3 §9.3 fixe un format `{ data, meta }` en succès et `{ data: null, errors: [...] }` en erreur. C'est un bon point de départ mais insuffisant :

1. Les codes d'erreur ne sont pas définis. Le frontend doit parser `message` (string libre) → fragile.
2. Pas de versionnement sémantique des erreurs : on peut casser un front sans s'en rendre compte.
3. Pas de format pour la pagination cursor — un front qui fait `GET /reservations?cursor=...` doit deviner la forme de réponse.
4. Pas d'identifiant de corrélation exposé au client pour le support.

Ces manques coûtent cher dès qu'on commence à écrire le front et les intégrateurs tiers.

## Decision

Format de réponse unifié, **stablé par version d'API** (le préfixe `/api/v1/...` garantit qu'on ne casse pas un client quand on passe en v2) :

### Succès — `200/201/204`

```json
{
  "data": { "id": "018e3a4c-...-v7", "...": "..." },
  "meta": {
    "request_id": "01HXY...ULID",
    "server_time": "2026-07-12T08:42:13.512Z",
    "lamport_seq": 1042
  }
}
```

`meta.lamport_seq` est omis sur les endpoints sans causalité. `meta.request_id` est **toujours** présent et réutilisé dans les logs serveur (clé `X-Request-Id` côté HTTP).

### Liste paginée — `200`

```json
{
  "data": [ { "id": "..." }, { "id": "..." } ],
  "meta": {
    "request_id": "...",
    "next_cursor": "eyJpZCI6IjAxOEUzQTRD...",  // opaque, base64 du dernier id v7
    "has_more": true
  }
}
```

### Erreur — `4xx/5xx`

```json
{
  "data": null,
  "errors": [
    {
      "code": "RESERVATION_UNAVAILABLE",
      "message": "Plus de disponibilité pour ces dates.",
      "field": "check_in_date",          // optionnel, pour erreurs de validation
      "details": { "conflicts": ["..."] } // optionnel, structuré
    }
  ],
  "meta": {
    "request_id": "..."
  }
}
```

### Catalogue de codes d'erreur (initial)

| Code | HTTP | Domaine |
|---|---|---|
| `VALIDATION_FAILED` | 422 | générique |
| `RESOURCE_NOT_FOUND` | 404 | générique |
| `TENANT_FORBIDDEN` | 403 | multi-tenant |
| `SUBSCRIPTION_SUSPENDED` | 402 | Module 7 |
| `IDEMPOTENCY_CONFLICT` | 409 | toute écriture offline |
| `RESERVATION_UNAVAILABLE` | 409 | Module 9 |
| `PAYMENT_FAILED` | 402 | Module 30 |
| `RATE_LIMIT_EXCEEDED` | 429 | générique |
| `INTERNAL_ERROR` | 500 | générique, jamais de stack trace exposée |

Les codes sont en **SCREAMING_SNAKE_CASE**, **stables par version d'API**. Ajouter un code = nouvelle entrée dans `app/Http/Errors/ErrorCode.php` (enum PHP 8.3 backed) et bump du journal.

## Consequences

Positive:
- Le front et les intégrateurs tiers écrivent `switch (err.code) ...` plutôt que `err.message.includes(...)` → couplage stable.
- `meta.request_id` côté client = même identifiant côté logs → support et debugging fiables.
- Compatibilité ascendante garantie par le versionnement d'URL.
- Erreurs structurées (`details`) permettent des UX riches sans re-parser un message.

Negative:
- Catalogue à maintenir vivant → discipline de revue obligatoire.
- Erreurs de validation Laravel standards (HTTP 422 avec tableau de messages) doivent être converties par un middleware `MapValidationExceptionToApiResponse`. Coût one-shot, négligeable.
- `meta.lamport_seq` peut exposer le niveau de concurrence (utile en interne, potentiellement sensible pour des attaquants). Atténué en ne le retournant que sur les endpoints où c'est non-trivial.

## Alternatives considered

- **JSON:API** (spec publique) : trop lourd pour notre échelle, sur-spécifie le format de relation embedding. Rejeté.
- **RFC 7807 (Problem Details for HTTP APIs)** : propre mais limité ; n'a pas d'équivalent pour la pagination cursor native et le `request_id`. On s'en inspire sans l'adopter.
- **Codes HTTP seuls (200/201/204/404/422)** : minimal mais perd toute sémantique métier. Rejeté.

## Re-evaluation trigger

- Plus de 50 codes d'erreur → on introduit une convention de namespace (ex. `RESERVATIONS.DATES_OVERLAPPING`).
- Des clients tiers majeurs (OTA, channel manager) exigent un format propriétaire → on expose un adaptateur `Accept: application/vnd.hotel-erp.v1+json` et un second adapter, jamais de format tiers par défaut.
