# ADR-0026 — Audit log viewer (`/platform/audit-logs`)

**Date** : 2026-07-17
**Statut** : Accepté
**Volée par** : Sprint 1C

## Contexte

L'append-only `audit_logs` table existe depuis la Phase 0
(migration `2026_07_12_000001_create_audit_logs_table.php`).
L'`AuditTrailEntry` y écrit en static via `DB::table('audit_logs')->insert()` ;
les `ReservationController` et `ScopeToCurrentEstablishment` middleware
y lisent en direct pour tracer les requêtes.

Mais **aucune route REST exposée** : impossible de consulter le
journal depuis l'UI, ce qui rend impossible la conformité RGPD
(demandes de droit d'accès / oubli) et l'investigation d'incident.

Le besoin en sprint 1C : un viewer minimal qui marche, plateforme-admin
d'abord, sans pousser un backend state-heavy.

## Décision

### Backend (`hotel-erp-api/`)

- **Nouveau** `App\Http\Controllers\Api\V1\Identity\AuditLogController` :
  - `GET /api/v1/audit-logs` — paginé cursor (par 50, max 200).
  - Filtres server-side : `establishment_id`, `actor_id`, `action`,
    `auditable_type`, `auditable_id`, `request_id`, `from`, `to`.
  - **Scoping** : si `user.is_platform_admin` (lu via le model
    `User` déjà chargé par Sanctum), aucune clause WHERE ajoutée.
    Sinon, on lit le header `X-Establishment-Id` (déjà positionné par
    le scope middleware) et on force
    `WHERE establishment_id = :scope`. Si pas d'établissement actif
    pour un non-platform-admin → 403.
  - Pas de FormRequest dédié (read-only, pas de payload). Validation
    des UUIDs via `cursorPaginate` → `QueryException` convertie en 422.
- **Nouveau** `App\Http\Resources\Identity\AuditLogResource` :
  - Décode `old_values` / `new_values` (JSONB) en `array | null`.
  - Normalise `created_at` en ISO-8601 UTC.
  - Wrap standard `{ data, meta }` (`ApiResource::$wrap = "data"`).

### Frontend (`hotel-erp-web/`)

- **Nouveau** `apps/app/src/features/audit/hooks.ts` :
  - `useAuditLogList(args)` — TanStack Query, key-stable pour
    invalidation propre, `placeholderData: keepPreviousData`.
- **Nouvelle page** `apps/app/app/platform/audit-logs/page.tsx` :
  - Filtres : `action`, `establishment_id`, `actor_id`.
  - Tableau : date · établissement · action (badge coloré par
    heuristique created/updated/deleted) · cible (FQCN → short name)
    · acteur (—/Système/UUID).
  - Clic sur ligne → `AuditDetailSheet` avec `old_values` /
    `new_values` formatés (`<pre>` JSON coloré).
- **Sidebar** : « Journal d'audit » ajouté sous « Support ».

### API client (`packages/api-client/src/modules/audit.ts`)

- `AuditClient.list(args)` — un seul endpoint en V1 (`GET /audit-logs`).
  Lecture seule partout — pas de `create/update/delete`.

### Types (`packages/domain-types/src/identity.ts`)

- `AuditLog` resource shape aligné sur `AuditLogResource`.
- `AuditAction` typé `string` (lax — chaque module métier émet
  ses propres libellés : `created`/`updated`/`deleted`/`TaxCreated`/
  `RoomStatusChanged`/etc.).

## Conséquences

- **Conformité RGPD** débloquée : un client peut désormais suivre
  la trace de chaque action le concernant via `actor_id` ou
  `request_id`.
- **Investigation d'incident** : corrélation entre `request_id`
  client et `request_id` backend (ADR-0001).
- **Pas de hooks suppressions** : la table est en `REVOKE UPDATE,
  DELETE` au niveau `app_user` (`2026_07_12_000001_create_audit_logs_table.php`).
  Encore moins d'option ici.
- **Volume** : un cursor paginé à 200 max limite l'impact. Pour de
  l'analytics long-terme, on envisagera un export Stream vers
  S3 dans un sprint futur.

## ADR-0026 — règle

> Toute consultation d'audit passe par `/platform/audit-logs`. Pas
> de duplication dans les pages module : chaque module expose un
> lien « Voir l'historique » qui **filtre en amont** sur son
> `auditable_type` (ex. `/platform/audit-logs?auditable_type=...`).
