# Sprint F2 (Frontend) — Check-in/out complet

> **Statut** : Planifié  
> **Date** : 02/08/2026  
> **Durée estimée** : 8-10 jours-homme  
> **Branche** : `feat/frontend/checkinout-complete`  
> **Trigger** : Audit frontend (01/08/2026) — check-in/out UI n'envoie pas d'idempotency_key, pas d'early/late, pas de signature, pas de payment intégré, pas de bouton no-show, pas de state machine miroir.

---

## Objectif

Aligner le check-in/out UI sur le contrat backend complet (Sprint M2).

**Critères d'acceptation** :

- Les mutations check-in/check-out envoient automatiquement un `idempotency_key` (UUID v7 via `mintIdempotencyKey()`)
- Le check-out déclenche un step de paiement avant clôture si le solde > 0
- Un bouton "Marquer no-show" est disponible dans `reservation-list-page.tsx`
- Les early/late fees sont affichés en temps réel après calcul (champ `expected_check_in_time` / `expected_check_out_time`)
- La state machine miroir (`availableReservationActions(status)`) est utilisée partout
- Zod schemas `check-in.schema.ts`, `check-out.schema.ts`, `reservation.schema.ts`

---

## Tickets

### F2-T1 — Idempotency key automatique
**Fichiers** : 
- `apps/app/src/features/check-in/presentation/use-check-in-out.ts:16-56`

Générer `idempotency_key = mintIdempotencyKey()` avant chaque mutation :
```ts
const useCheckIn = () => useMutation({
  mutationFn: ({ reservationId, roomId }) => 
    client.checkIn.performCheckIn(reservationId, {
      room_id: roomId,
      idempotency_key: mintIdempotencyKey(), // ✅
    }),
  ...
});
```

### F2-T2 — Étape payment au check-out
**Fichiers** :
- `apps/app/src/features/check-in/presentation/check-out-sheet.tsx:24-96`

Ouvrir un modal de paiement (`useCreatePayment`) AVANT le check-out si `balance > 0` :
1. Liste des paiements disponibles (cash, card, etc.)
2. Saisie du montant + méthode
3. POST `/billing/payments`
4. Re-vérifier le solde
5. Si solde = 0 → autoriser check-out

### F2-T3 — Bouton "Marquer no-show"
**Fichier** : `apps/app/src/features/reservations/presentation/reservation-list-page.tsx:175-208`

Ajouter une colonne "Actions" avec :
- Bouton "Marquer no-show" (sur réservation CONFIRMED/GUARANTEED/CHECKED_IN)
- Modal de confirmation + raison
- Consomme `client.reservations.markNoShow(id, { reason })`

### F2-T4 — Early/Late affichés
**Fichiers** :
- `apps/app/src/features/check-in/presentation/check-in-sheet.tsx`
- `apps/app/src/features/check-in/presentation/check-out-sheet.tsx`

Ajouter champs optionnels :
- `expected_check_in_time` / `expected_check_out_time` (DateTime)
- Afficher le supplément retourné par le backend (cf. `check-in.ts:29` côté api-client)

### F2-T5 — State machine miroir
**Fichiers** :
- `apps/app/src/features/reservations/domain/reservation.ts` (nouveau)
- `apps/app/src/features/check-in/domain/check-in.ts` (nouveau)
- `apps/app/src/features/folio/domain/folio.ts` (nouveau)

Helpers :
```ts
// reservation.ts
export type ReservationStatus = 'DRAFT'|'PENDING'|'CONFIRMED'|'GUARANTEED'|'CHECKED_IN'|'CHECKED_OUT'|'NO_SHOW'|'CANCELLED'|'ARCHIVED';

export function availableReservationActions(status: ReservationStatus): ('confirm'|'guarantee'|'checkIn'|'checkOut'|'noShow'|'cancel')[] {
  const map: Record<ReservationStatus, string[]> = {
    DRAFT: ['confirm', 'cancel'],
    PENDING: ['confirm', 'cancel'],
    CONFIRMED: ['guarantee', 'checkIn', 'cancel', 'noShow'],
    GUARANTEED: ['checkIn', 'cancel', 'noShow'],
    CHECKED_IN: ['checkOut', 'noShow'],
    CHECKED_OUT: [],
    NO_SHOW: [],
    CANCELLED: [],
    ARCHIVED: [],
  };
  return map[status] as any;
}
```

Utiliser dans `reservation-list-page.tsx` (DataTable) et `check-in-sheet.tsx` / `check-out-sheet.tsx`.

### F2-T6 — Zod schemas
**Fichiers** (nouveaux) :
- `apps/app/src/features/check-in/schemas/check-in.schema.ts`
- `apps/app/src/features/check-in/schemas/check-out.schema.ts`
- `apps/app/src/features/reservations/schemas/reservation.schema.ts`

Aligner sur les `FormRequest` backend (`CheckInRequest`, `CheckOutRequest`, `CreateReservationRequest`).

---

## Effort

| Ticket | Estimation |
|---|---|
| F2-T1 — Idempotency | 1j |
| F2-T2 — Payment checkout | 2j |
| F2-T3 — No-show | 1j |
| F2-T4 — Early/Late | 1j |
| F2-T5 — State machine | 2j |
| F2-T6 — Zod | 1j |
| **Total** | **~8j** |

---

## Dépendances

- **Bloqué par** : `domain-types` doit exposer `Reservation.performCheckIn`, `performCheckOut`, `markNoShow` (vérifier)
- **Bloque** : M3 (câblage CancellationPolicy sur CancelReservationAction)

---

## Risques

- Le payment flow peut diverger du backend (currencies, méthodes)
- L'idempotency_key peut générer des duplicates si plusieurs onglets ouverts
- La state machine doit rester synchronisée avec le backend (utiliser la même enum source)