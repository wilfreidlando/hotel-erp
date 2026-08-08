# Sprint F1 (Frontend) — Offline-first reception (Phase 1 critique)

> **Statut** : Planifié  
> **Date** : 02/08/2026  
> **Durée estimée** : 12-15 jours-homme  
> **Branche** : `feat/frontend/offline-first-reception`  
> **Trigger** : Audit frontend vs backend (01/08/2026) — reception page fait du `fetch()` brut hors-repository, schema PowerSync incomplet, RepositoryBundle n'expose que 2 entités.

---

## Objectif

Que la page `/reception` (terminal) fonctionne réellement offline, conformément à la spec Phase 1 du projet (ADR-0004, PowerSync + Lamport + idempotency).

**Critères d'acceptation globaux** :

- Le schéma PowerSync inclut `reservations`, `folios`, `folio_lines`, `housekeeping_tasks`, `pos_sales`, `pos_lines`, `guests`
- Le `RepositoryBundle` expose ces 7 entités (au lieu de 2 actuellement)
- `reception/page.tsx` utilise `createApiClient` + `useRepositoryBundle()` au lieu de `fetch` brut
- Les mutations check-in/check-out passent par le SDK PowerSync (queue offline + sync au reconnect)
- Un bouton "Force sync" est exposé dans `terminal-layout.tsx`
- Tests Playwright offline (désactiver le réseau, faire un check-in, réactiver, vérifier sync)

---

## Tickets

### F1-T1 — Compléter le schéma PowerSync
**Fichier** : `packages/offline/src/schema.ts:1-103`

Ajouter tables :
- `reservations` (colonnes : `id`, `establishment_id`, `reference`, `status`, `check_in_date`, `check_out_date`, `nights`, `guest_full_name`, `total_amount`, `currency`, `lamport_seq`, `created_offline`, `synced_at`)
- `folios` (`id`, `establishment_id`, `reservation_id`, `status`, `balance_cents`, `currency`, `lamport_seq`, `created_offline`, `synced_at`)
- `folio_lines` (`id`, `folio_id`, `establishment_id`, `source`, `description`, `quantity`, `unit_price_cents`, `total_cents`, `tax_id`, `occurred_at`, `lamport_seq`)
- `guests` (`id`, `establishment_id`, `first_name`, `last_name`, `email`, `phone`, `lamport_seq`)
- `housekeeping_tasks` (`id`, `establishment_id`, `room_id`, `assigned_user_id`, `status`, `started_at`, `completed_at`, `lamport_seq`)
- `pos_sales` (`id`, `establishment_id`, `number`, `table_id`, `status`, `server_user_id`, `total_cents`, `currency`, `opened_at`, `lamport_seq`, `created_offline`)
- `pos_lines` (`id`, `sale_id`, `establishment_id`, `item_id`, `quantity`, `unit_price_cents`, `total_cents`, `lamport_seq`)

### F1-T2 — Étendre `RepositoryBundle`
**Fichier** : `apps/app/src/application/providers/repository-provider.tsx:29-32`

Exposer les 7 repositories (PowerSync + HTTP) :
```ts
const bundle: RepositoryBundle = {
  rooms: usePowerSync ? powersyncRoomsRepo : httpRoomsRepo,
  establishments: ...,
  reservations: usePowerSync ? powersyncReservationsRepo : httpReservationsRepo,
  folios: ...,
  housekeeping: ...,
  maintenance: ...,
  pos: ...,
  guests: ...,
};
```

### F1-T3 — Réécrire `reception/page.tsx` pour utiliser les repositories
**Fichier** : `apps/app/app/(terminal)/reception/page.tsx:99-135`

Remplacer `fetch('/terminals?establishment_id=...')` par :
```ts
const { reservations, rooms } = useRepositoryBundle();
const { data: terminals } = useQuery({
  queryKey: ['terminals', establishmentId],
  queryFn: () => reservations.list({ terminalId, today: true }),
});
```

### F1-T4 — Mutations check-in/out via PowerSync
**Fichiers** : 
- `packages/repositories/src/reservations/powersync-reservations.repository.ts:39-77` (étendre avec `checkIn`, `checkOut`, `markNoShow`)
- Pattern : `setStatus()` de `PowerSyncRoomsRepository` comme modèle (lamport_seq++, write local, queue sync)

### F1-T5 — Sync au boot + bouton "Force sync"
**Fichiers** :
- `apps/app/src/application/offline/offline-provider.tsx:43-92` : connecter `client.reservations.syncReservations()` au boot
- `apps/app/app/(terminal)/reception/page.tsx` : bouton qui appelle `db.connect(new HttpBackend(token))`

### F1-T6 — Tests Playwright offline
**Fichier** : `apps/app/e2e/offline-reception.spec.ts` (nouveau)

Scénario :
1. Login + ouvrir `/reception`
2. Désactiver le réseau (Playwright `page.context().setOffline(true)`)
3. Faire un check-in (le mutation doit être enqueued localement)
4. Vérifier que la réservation apparaît avec status `CHECKED_IN` localement
5. Réactiver le réseau
6. Vérifier que la mutation est envoyée au backend et confirmée

---

## Effort

| Ticket | Estimation |
|---|---|
| F1-T1 — Schema | 2j |
| F1-T2 — RepositoryBundle | 1j |
| F1-T3 — Reception rewrite | 2j |
| F1-T4 — Mutations PowerSync | 3j |
| F1-T5 — Sync + Force | 1j |
| F1-T6 — Tests E2E offline | 2j |
| **Total** | **~11j** |

---

## Dépendances

- **Bloqué par** : `packages/domain-types` doit exposer `Folio`, `FolioLine`, `Guest`, `PosSale`, `PosLine`, `HousekeepingTask` (à vérifier ; certains existent déjà)
- **Bloque** : Phase 1 du projet (offline reception = release critique)

---

## Risques

- Le SDK PowerSync a une capacité limitée (~10k rows sync) — surveiller le volume
- La migration du `fetch` brut vers les repositories peut révéler des bugs latents (champs manquants, erreurs silencieuses)
- Les tests offline en CI sont instables (timing, race conditions) — peut nécessiter retries