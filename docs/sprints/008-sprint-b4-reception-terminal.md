# Sprint B4 — Réception terminal réelle

> **Phase** : B (E2E workflows)
> **Effort** : 5 jours-homme
> **Dépendances** : A ✅, B1 ✅ (Folio + check-in), B2 ✅ (Pricing)
> **Status** : ⬜ Pending
> **Findings fermés** : C5 (HOTFIX-CHECKLIST)

## Objectif

Réécrire la page `(terminal)/reception/page.tsx` qui est actuellement un placeholder hardcodé avec des données fictives (HOTFIX-CHECKLIST#c5). La brancher aux vraies données via PowerSync + repository pattern.

À l'issue : la page terminal affiche les vraies données de l'établissement en temps réel (rooms, today arrivals, today departures, alerts), fonctionne offline (PowerSync), et supporte les actions rapides (check-in, check-out, housekeeping).

## Tâches

### B4.1 — Endpoint `GET /terminals/{id}/state` (1 h)

**Fichier** : `hotel-erp-api/app/Http/Controllers/Api/V1/Terminal/TerminalStateController.php` (nouveau)

Retourne :
```json
{
  "data": {
    "establishment": { "id": "...", "name": "...", "room_count": 120, "terminal_count": 8 },
    "rooms_by_status": {
      "vacant_clean": 16,
      "vacant_dirty": 8,
      "occupied_clean": 80,
      "occupied_dirty": 4,
      "inspected": 12,
      "blocked": 0,
      "out_of_service": 0
    },
    "today_arrivals": [...10 reservations...],
    "today_departures": [...10 reservations...],
    "in_house": [...guests currently checked in...],
    "alerts": [
      { "type": "maintenance_open", "room": "401", "since": "..." },
      { "type": "housekeeping_overdue", "room": "208", "since": "..." }
    ]
  },
  "meta": {...}
}
```

### B4.2 — PowerSync repositories manquants (1.5 h)

Pour l'instant seul `rooms` a un PowerSync repository. Créer :
- `packages/repositories/src/reservations/powersync-reservations.repository.ts`
- `packages/repositories/src/maintenance/powersync-maintenance.repository.ts`
- `packages/repositories/src/housekeeping/powersync-housekeeping.repository.ts`

Tous suivent le pattern de `powersync-rooms.repository.ts` (SQL local sur SQLite + sync avec backend via PowerSync).

Ajouter les tables au schéma PowerSync (`packages/offline/schema.ts`) :
```typescript
{
  name: 'reservations',
  columns: [
    { name: 'establishment_id', type: 'TEXT', indexed: true },
    { name: 'reference', type: 'TEXT', indexed: true },
    { name: 'status', type: 'TEXT', indexed: true },
    // ... etc.
  ],
},
```

### B4.3 — Réécrire `(terminal)/reception/page.tsx` (2 h)

**Fichier** : `apps/app/app/(terminal)/reception/page.tsx`

Supprimer les données hardcodées. Brancher sur :
- `useTerminalState(terminalId)` (TanStack Query hook)
- Rooms via `useRoomList()` (déjà câblé)
- Today arrivals via `useReservationsToday({ type: 'arrivals' })`

Architecture de la page :
```typescript
'use client';

export default function ReceptionPage() {
  const { terminalId } = useCurrentTerminal();
  const { data: state, isLoading } = useTerminalState(terminalId);

  if (isLoading) return <PageSpinner />;

  return (
    <div>
      <Header establishment={state.establishment} onlineStatus={...} />
      <StatsGrid stats={state.rooms_by_status} />
      <QuickActions />  {/* Check-in, Check-out, Housekeeping, Maintenance */}
      <ArrivalsList reservations={state.today_arrivals} />
      <DeparturesList reservations={state.today_departures} />
      <AlertsList alerts={state.alerts} />
    </div>
  );
}
```

### B4.4 — Action tiles fonctionnels (0.5 h)

Les 4 ActionTile de la page doivent ouvrir des Sheets (et non être des boutons inactifs) :
- "Check-in" → ouvre `CheckInSheet` (créé en B1)
- "Check-out" → ouvre `CheckOutSheet` (créé en B1)
- "Marquer propre" → ouvre `HousekeepingTaskSheet` (nouveau, ouvre la liste des tâches du jour)
- "Maintenance" → ouvre `MaintenanceOpenTicketDialog` (existe déjà)

### B4.5 — Test E2E Playwright offline (0.5 h)

**Fichier** : `apps/app/e2e/reception-offline.spec.ts`

Test :
1. Login + aller sur `/reception`
2. Couper le réseau (Playwright `context.setOffline(true)`)
3. Vérifier que la page affiche toujours les données (via PowerSync cache local)
4. Cliquer sur "Check-in" → la sheet s'ouvre, on peut créer un check-in
5. Reconnecter le réseau → vérifier que le check-in est synchronisé

## Quality gates

```bash
# Backend
cd hotel-erp-api
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
php artisan test --parallel --coverage --min=80

# Frontend
cd ../hotel-erp-web/apps/app
pnpm lint
pnpm typecheck
pnpm test --coverage
pnpm test:e2e  # tous les specs Playwright
pnpm build
```

## Commits

```
feat(terminal): add GET /terminals/{id}/state endpoint

Refs: docs/sprints/008-sprint-b4-reception-terminal.md
Refs: HOTFIX-CHECKLIST.md#c5
```

```
feat(powersync): add repositories for reservations, maintenance, housekeeping

Refs: docs/sprints/008-sprint-b4-reception-terminal.md
```

```
fix(terminal): rewrite reception page with real data via useTerminalState hook

Refs: docs/sprints/008-sprint-b4-reception-terminal.md
Refs: HOTFIX-CHECKLIST.md#c5
```

```
feat(terminal): wire quick actions (check-in, check-out, housekeeping, maintenance)

Refs: docs/sprints/008-sprint-b4-reception-terminal.md
```

```
test(e2e): add Playwright offline test for reception page

Refs: docs/sprints/008-sprint-b4-reception-terminal.md
```

## Critère d'acceptation

- ✅ Endpoint `GET /terminals/{id}/state` fonctionnel avec données réelles
- ✅ 3 nouveaux PowerSync repositories (reservations, maintenance, housekeeping)
- ✅ Page `(terminal)/reception` connectée aux vraies données (pas de hardcoded)
- ✅ Les 4 ActionTile ouvrent des sheets fonctionnelles
- ✅ Test E2E offline passe (cache local → reconnexion → sync)
- ✅ 0 régression
- ✅ HOTFIX-CHECKLIST#c5 marqué ✅