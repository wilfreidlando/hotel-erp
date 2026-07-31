# ADR-0017 — PowerSync Offline-First Architecture

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead, Lead dev frontend
- **Supersède** : aucune

## Contexte

Les modules opérationnels (Réception, POS, Housekeeping, Maintenance, Caisse) doivent fonctionner **offline** : un terminal dans un sous-sol sans Wi-Fi, un bar en terrasse avec une connexion intermittente, une femme de chambre en fin de couloir. On ne peut pas se permettre qu'un check-in attende 5 secondes pour un round-trip réseau.

On utilise **PowerSync** comme couche de synchronisation :

- **Côté client** : SQLite local alimenté par PowerSync. Les requêtes se font en SQL natif sur SQLite, jamais via TanStack Query.
- **Côté serveur** : Postgres + bucket MongoDB. PowerSync consomme un flux de logical replication et pousse les deltas au client.
- **Sync rules** : fichier YAML (`docs/architecture/powersync-sync-rules.yml`) qui définit pour chaque table quelles lignes sont visibles (filtre par `establishment_id`).

Le pattern d'abstraction est documenté dans ADR-0014 §3.5 : `Repository<T>` interface, deux implémentations (HTTP / PowerSync), choisies une fois au niveau du `RepositoryProvider`.

## Décision

### 1. Architecture

```
┌─────────────────────────────────────────────────────────────────────┐
│                         Frontend (Next.js)                          │
│                                                                     │
│  ┌─────────────┐    ┌────────────────┐    ┌──────────────────────┐  │
│  │  TanStack    │    │  Repository    │    │  PowerSync          │  │
│  │  Query       │◄──►│  Provider      │◄──►│  (HTTP backend OR   │  │
│  │  (online)    │    │  (mode=...)    │    │   SQLite local)     │  │
│  └─────────────┘    └────────────────┘    └──────────────────────┘  │
│         │                  │                       │               │
│         ▼                  ▼                       ▼               │
│  ┌─────────────┐    ┌────────────────┐    ┌──────────────────────┐  │
│  │ API client  │    │ HTTP Repo      │    │ PowerSync Repo       │  │
│  │ @hotel-erp/ │    │ (online only)  │    │ (offline-first)      │  │
│  │ api-client  │    │                │    │                      │  │
│  └─────────────┘    └────────────────┘    └──────────────────────┘  │
└─────────────────────────────────────────────────────────────────────┘
                              │
                              │ HTTP (when online)
                              ▼
┌─────────────────────────────────────────────────────────────────────┐
│                         Backend (Laravel)                           │
│  ┌─────────────┐    ┌────────────┐    ┌──────────────────────┐    │
│  │ Controllers │◄──►│   RLS +    │◄──►│  PowerSync service   │    │
│  │             │    │   Tenancy  │    │  (replicates to      │    │
│  └─────────────┘    └────────────┘    │   MongoDB bucket)    │    │
│                                       └──────────────────────┘    │
└─────────────────────────────────────────────────────────────────────┘
```

### 2. Tables synchronisées (V1)

Pour Sprint A1, **5 tables** sont dans le schéma PowerSync (`packages/offline/schema.ts`) :

| Table | Pourquoi sync offline | Repository |
|---|---|---|
| `rooms` | Room rack, statut housekeeping visible offline | ✅ `PowerSyncRoomsRepository` |
| `room_categories` | Catalogue de catégories (rarement modifié) | ❌ HTTP-only (lu en setup) |
| `maintenance_tickets` | Technicien ouvre/ferme des tickets offline | ❌ HTTP-only (Sprint B4) |
| `rate_plans` | Tarification locale pour calcul offline | ❌ HTTP-only (Sprint B4) |
| `establishments` | Métadonnées de l'établissement actif | ❌ HTTP-only (Sprint B4) |

Le pattern est posé. L'extension à d'autres tables est mécanique.

### 3. Idempotence offline

Toutes les écritures offline utilisent un **UUID v7** généré côté client (time-ordered, pas de conflit de génération) + un `idempotency_key` unique par opération critique. Le serveur fait un upsert sur l'id : pas de duplicate creation sur retry réseau. Cf. ADR-0021.

### 4. Conflits

La résolution est **Last-Write-Wins (LWW)** sur la colonne `lamport_seq` (cf. ADR-0004) :
- Chaque table offline-writable a une colonne `lamport_seq BIGINT NOT NULL DEFAULT 0`.
- Le client incrémente localement avant chaque write.
- Le serveur garde la valeur max `(client_lamport, server_lamport)`.

### 5. Implémentation actuelle (Sprint A1)

- `@hotel-erp/offline` : 109 lignes (`database.ts`, `schema.ts`, `idempotency.ts`, `conflict-resolution.ts`, `status-store.ts`).
- `apps/app/src/application/offline/offline-provider.tsx` : 93 lignes, gère `connect()` et la connexion HTTP backend.
- `apps/app/src/application/providers/repository-provider.tsx` : 90 lignes, switch entre HTTP et PowerSync selon `mode="backoffice" | "terminal"`.

## Conséquences

### Positives

- ✅ Terminal utilisable sans réseau (sous-sol, terrasse, panne Wi-Fi).
- ✅ Pas de perte de données même en cas de déconnexion longue.
- ✅ Pattern repository permet de tester la logique métier en isolation (mockable).
- ✅ PowerSync gère nativement la résolution de conflits (Lamport).

### Négatives (assumées)

- ⚠️ SQLite client doit être initialisé au boot du terminal (coût de 200-500ms). Acceptable en PWA (déjà géré par Service Worker).
- ⚠️ PowerSync Cloud est payant en prod. Self-hosting ajoute de l'ops (cf. ADR-0001).
- ⚠️ Le repository pattern n'est pas encore consommé partout (cf. Sprint A1.5 note). Migration progressive.

## Alternatives considérées

- **Redux + Redux Persist** (rejetée) : pas de résolution de conflits native, codage manuel.
- **Realtime DB (Firebase, Supabase)** (rejetée) : couplage fort à un vendor SaaS, RLS moins mature que Postgres.
- **Sync manuel via WebSocket** (rejetée) : 6 mois de développement pour atteindre la fiabilité de PowerSync.

## Liens

- ADR-0001 (tech stack)
- ADR-0003 (UUID v7)
- ADR-0004 (Lamport clock)
- ADR-0014 (frontend architecture refactor — repository pattern)
- ADR-0021 (offline idempotence)
- `docs/architecture/powersync-sync-rules.yml`
- `packages/offline/schema.ts`
- `packages/repositories/src/rooms/powersync-rooms.repository.ts`