# Sprint F4 (Frontend) — Reverb client (real-time)

> **Statut** : Planifié  
> **Date** : 02/08/2026  
> **Durée estimée** : 4-5 jours-homme  
> **Branche** : `feat/frontend/reverb-realtime`  
> **Trigger** : Audit (01/08/2026) — aucun client WebSocket, polling uniquement (5-10s délai), 4 pages concernées.

---

## Objectif

Connecter le frontend Next.js aux broadcasts Reverb du backend pour avoir des mises à jour temps réel (sans polling).

**Critères d'acceptation** :

- `ReverbProvider` qui établit la connexion WebSocket à `/reverb/apps/...`
- Hook `useReverbChannel(channel)` qui s'abonne et appelle `queryClient.invalidateQueries` sur événement
- Câblé sur `reception/page.tsx` (RoomStatusChanged) et `reservations/page.tsx` (ReservationCreated, ReservationCancelled)
- Remplacement des `refetchInterval` 5-10s par des invalidations event-driven

---

## Tickets

### F4-T1 — ReverbProvider
**Fichier** : `apps/app/src/application/realtime/reverb-provider.tsx` (nouveau)

```ts
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

export function ReverbProvider({ children }: { children: React.ReactNode }) {
  useEffect(() => {
    window.Pusher = Pusher;
    window.Echo = new Echo({
      broadcaster: 'reverb',
      key: process.env.NEXT_PUBLIC_REVERB_APP_KEY,
      wsHost: process.env.NEXT_PUBLIC_REVERB_HOST,
      wsPort: process.env.NEXT_PUBLIC_REVERB_PORT,
      forceTLS: false,
    });
  }, []);
  return <>{children}</>;
}
```

### F4-T2 — Hook `useReverbChannel`
**Fichier** : `apps/app/src/application/realtime/use-reverb-channel.ts` (nouveau)

```ts
export function useReverbChannel(
  channel: string,
  events: Record<string, (data: any) => void>,
) {
  useEffect(() => {
    const ch = window.Echo.channel(channel);
    Object.entries(events).forEach(([event, handler]) => ch.listen(event, handler));
    return () => {
      Object.keys(events).forEach(event => ch.stopListening(event));
      window.Echo.leave(channel);
    };
  }, [channel]);
}
```

### F4-T3 — Câblage sur reception
**Fichier** : `apps/app/app/(terminal)/reception/page.tsx`

S'abonner à `private-establishment.{id}` pour `RoomStatusChanged` → invalider `['rooms', establishmentId]`.

### F4-T4 — Câblage sur reservations
**Fichier** : `apps/app/app/(backoffice)/reservations/page.tsx`

S'abonner à `ReservationCreated`, `ReservationCancelled`, `CheckInCompleted`, `CheckOutCompleted` → invalider `['reservations']`.

### F4-T5 — Suppression des polls
**Fichiers** :
- `apps/app/app/(terminal)/reception/page.tsx:121` (refetchInterval: 5_000)
- `apps/app/src/features/notifications/hooks.ts:155` (refetchInterval: 10_000)
- `apps/app/app/(terminal)/kds/page.tsx:53` (refetchInterval: 5_000)
- `apps/app/src/features/pos/hooks/use-pos.ts:40, 110, 277` (refetchInterval: 10-15_000)

Remplacer par `refetchOnWindowFocus: true` (fallback) + invalidation Reverb (primaire).

---

## Effort

| Ticket | Estimation |
|---|---|
| F4-T1 — Provider | 1j |
| F4-T2 — Hook | 0.5j |
| F4-T3 — Câblage reception | 1j |
| F4-T4 — Câblage reservations | 1j |
| F4-T5 — Suppression polls | 0.5j |
| **Total** | **~4j** |

---

## Dépendances

- **Bloqué par** : backend expose `pusher` events sur les bons channels (à vérifier)
- **Bloqué par** : env vars `NEXT_PUBLIC_REVERB_*` configurées dans `.env.local`

---

## Risques

- Reverb nécessite HTTPS en production (WSS)
- Le SDK `laravel-echo` est lourd (~200kB) — envisager lazy load
- Reconnexion automatique peut perdre des events → backend doit inclure l'état courant dans le payload