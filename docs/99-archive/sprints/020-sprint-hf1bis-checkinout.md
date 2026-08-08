# Sprint HF1bis — Check-in / Check-out Critical Fixes

> **Statut** : Planifié  
> **Date** : 01/08/2026  
> **Durée estimée** : 1.5 jours (~10.5h)  
> **Branche** : `hotfix/sprint-hf1bis-checkinout`  
> **Trigger** : Audit statique du module check-in/check-out (01/08/2026) ayant révélé 8 bugs critiques et 20+ fonctionnalités hôtelières manquantes.

---

## Objectif

Restaurer la cohérence transactionnelle du check-in/check-out, créer les events manquants (GuestCheckedIn, CheckInCompleted, CheckOutCompleted), brancher les listeners, aligner sur les FormRequests, et mapper les exceptions en codes HTTP stables.

**Critères d'acceptation globaux** :

- Check-in et check-out enveloppés dans une `DB::transaction()` unique
- Listener `NotifyOnCheckInCompleted` déclenché correctement (welcome housekeeping, etc.)
- Idempotency_key persistée sur folios et utilisée pour dédupliquer
- FormRequests `CheckInRequest` / `CheckOutRequest` créés et utilisés
- Exceptions `FolioNotBalancedException` / `RoomNotAssignableException` → 409/422 au lieu de 500
- Status transition via `canTransitionTo()` (pas de bypass)
- `lockForUpdate()` sur Reservation pour bloquer les races

---

## Contexte

Le module check-in/check-out a été livré en Sprint B1 avec un contrat HTTP correctement câblé (frontend ↔ backend), mais :

- Pas de transaction globale → états partiels possibles
- Listener `NotifyOnCheckInCompleted` enregistré sur event `GuestCheckedIn` qui **n'existe pas** → notification housekeeping jamais déclenchée
- `idempotency_key` acceptée dans le payload check-in mais **colonne absente** de la migration folios → valeur perdue
- Validation inline `$request->validate()` au lieu de FormRequests dédiés
- Exceptions domain non catchées → 500 générique au lieu de 409/422
- `$reservation->update(['status' => ...])` contourne la machine d'état
- `lockForUpdate` absent → race conditions possibles entre 2 terminaux

Le module se contente de l'enveloppe du check-in/check-out (statuts + folio + room), sans aucune des fonctions hôtelières attendues (night audit, facturation automatique, taxes, no-show, early/late, partials, groupes) — celles-ci sont traitées dans le Sprint M2.

---

## Tickets

### CK-T1 — Créer les 3 events manquants + brancher les listeners

**Fichiers à créer** :
- `app/Domain/Reservation/Events/GuestCheckedIn.php`
- `app/Domain/Reservation/Events/CheckInCompleted.php`
- `app/Domain/Reservation/Events/CheckOutCompleted.php`

**Pattern** :
```php
final class GuestCheckedIn extends DomainEvent
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $actorId,
    ) {
        parent::__construct(establishmentId: app(TenancyContext::class)->currentEstablishmentId() ?? '');
    }
}
```

**Modifications** :
- `app/Listeners/Notifications/NotifyOnCheckInCompleted.php` : remplacer l'import mort-né par le bon event
- `app/Providers/DomainServiceProvider.php` (l.292-295) : mettre à jour le binding pour pointer sur `GuestCheckedIn::class`
- Ajouter bindings pour `CheckInCompleted::class` (housekeeping notify) et `CheckOutCompleted::class` (satisfaction survey trigger, profile update)

**Acceptance** : un check-in réussi déclenche effectivement la notification housekeeping.

---

### CK-T2 — Wrapper check-in/out dans `DB::transaction()`

**Fichiers** :
- `app/Http/Controllers/Api/V1/Reservation/CheckInOutController.php` (méthodes `checkIn` l.57-124, `checkOut` l.133-187)

**Bug actuel** : les actions ouvrent leurs propres transactions internes (via `BaseAction::transaction()`) → si une étape échoue après l'ouverture du folio, état partiel persisté.

**Correctif** :
```php
public function checkIn(CheckInRequest $request, string $id): JsonResponse
{
    $reservation = Reservation::query()
        ->where('id', $id)
        ->with('lines')
        ->lockForUpdate()
        ->firstOrFail();

    // Garde idempotence
    if ($reservation->statusEnum() === ReservationStatus::CHECKED_IN) {
        return (new ReservationResource($reservation))->response();
    }

    try {
        return DB::transaction(function () use ($reservation, $request): JsonResponse {
            // ... toute la séquence existante
            // Émettre l'event GuestCheckedIn ICI, après commit
        });
    } catch (FolioNotBalancedException|RoomNotAssignableException $e) {
        // mapper vers code stable
    }
}
```

**Acceptance** : si une étape échoue, **rien** n'est persisté. Test : injecter un échec dans `ChangeRoomStatusAction` et vérifier que le folio créé en amont n'existe plus.

---

### CK-T3 — Créer CheckInRequest + CheckOutRequest FormRequests

**Fichiers à créer** :
- `app/Http/Requests/Api/V1/Reservation/CheckInRequest.php`
- `app/Http/Requests/Api/V1/Reservation/CheckOutRequest.php`

**Pattern `CheckInRequest`** :
```php
final class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'uuid', 'exists:rooms,id'],
            'expected_check_out_time' => ['nullable', 'date', 'after:now'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
```

**Controller** : remplacer `$request->validate(...)` par injection du FormRequest.

**Acceptance** : les erreurs de validation sont retournées au format ADR-0005 (data/errors/meta).

---

### CK-T4 — Mapper exceptions Folio/Room vers 409/422

**Fichier** : `bootstrap/app.php` (déjà partiellement couvert par HF1/T13)

**Mappings additionnels** :
```php
\App\Domain\Reservation\Exceptions\GuaranteeRequiredException::class => 422,
\App\Domain\Folio\Exceptions\FolioNotBalancedException::class => 409,
\App\Domain\Folio\Exceptions\FolioAlreadyClosedException::class => 409,
\App\Domain\Room\Exceptions\RoomNotAssignableException::class => 422,
\App\Domain\Pos\Exceptions\InvalidLineTransitionException::class => 409,
```

**Acceptance** : `CheckInOutContractTest` peut être resserré à `assertStatus(409|422)` au lieu de `assertStatus(500)`.

---

### CK-T5 — Persister `idempotency_key` sur folios (couplé à HF1/T11)

Voir HF1/T11. Le check-in transmet `idempotency_key` à `OpenFolioInput.idempotency_key` qui doit être persisté.

**Acceptance** : un 2e appel check-in avec le même `idempotency_key` retourne la réservation sans recréer de folio.

---

### CK-T6 — Utiliser `canTransitionTo()` avant update statut reservation

**Fichiers** :
- `app/Http/Controllers/Api/V1/Reservation/CheckInOutController.php` (l.117-119, l.180-182)

**Bug actuel** :
```php
$reservation->update(['status' => ReservationStatus::CHECKED_IN->value]);
// ❌ contourne la machine d'état, accepte CANCELLED → CHECKED_IN
```

**Correctif** :
```php
if (!$reservation->statusEnum()->canTransitionTo(ReservationStatus::CHECKED_IN)) {
    throw new \App\Domain\Reservation\Exceptions\InvalidReservationTransitionException(
        from: $reservation->statusEnum(),
        to: ReservationStatus::CHECKED_IN,
    );
}
$reservation->update(['status' => ReservationStatus::CHECKED_IN->value]);
```

**Acceptance** : check-in sur une réservation `CANCELLED` ou `CHECKED_OUT` retourne 409 `INVALID_TRANSITION`.

---

### CK-T7 — `lockForUpdate()` sur Reservation dans check-in/out

**Fichiers** :
- `app/Http/Controllers/Api/V1/Reservation/CheckInOutController.php` (l.65-68, l.140-143)

**Correctif** : remplacer `->firstOrFail()` par `->lockForUpdate()->firstOrFail()`.

**Acceptance** : 2 requêtes simultanées sur la même réservation sont sérialisées ; la 2e voit le statut déjà mis à jour.

---

### CK-T8 — Supprimer ou aligner le `check-in.ts` frontend fantôme

**Fichier** : `packages/api-client/src/modules/check-in.ts`

**Bug** : expose 13+ méthodes (`/check-ins`, `/check-outs`, `/shifts/*`) vers des routes backend **inexistantes**.

**Correctif** : marquer le fichier `@deprecated` ou réécrire pour pointer vers les vraies routes :
- `/reservations/{id}/check-in`
- `/reservations/{id}/check-out`
- `/pos/cash-session/*` (caisse POS)
- `/billing/cash-sessions/*` (caisse Billing)

**Acceptance** : aucun import de `check-in.ts` ne pointe vers du vide.

---

## Effort total

| Ticket | Estimation |
|---|---|
| CK-T1 — Events + listeners | 2h |
| CK-T2 — DB::transaction | 4h |
| CK-T3 — FormRequests | 1h |
| CK-T4 — Mapping exceptions | 1h (partagé avec HF1/T13) |
| CK-T5 — idempotency_key folios | 1h (partagé avec HF1/T11) |
| CK-T6 — canTransitionTo() | 0.5h |
| CK-T7 — lockForUpdate | 0.5h |
| CK-T8 — Frontend cleanup | 0.5h |
| **Total** | **~10.5h (≈ 1.5 jours)** |

---

## Livrables

- 1 commit par ticket (8 commits) sur branche `hotfix/sprint-hf1bis-checkinout`
- 3 nouveaux events : `GuestCheckedIn`, `CheckInCompleted`, `CheckOutCompleted`
- 2 nouveaux FormRequests : `CheckInRequest`, `CheckOutRequest`
- 1 listener réécrit : `NotifyOnCheckInCompleted`
- 1 nouvelle exception : `InvalidReservationTransitionException` (potentiellement)
- 1 fichier frontend corrigé : `packages/api-client/src/modules/check-in.ts`

---

## Tests de non-régression

Avant chaque commit :
```bash
php -l <fichier_modifié>
vendor/bin/pest tests/Feature/Api/V1/Reservation/CheckInOutContractTest.php
vendor/bin/pest tests/Architecture/ArchitectureTest.php
```

---

## Risques résiduels après HF1bis

- Pas de **room charge automatique** au check-in (nuit + tax de séjour)
- Pas de **night audit** (job quotidien)
- Pas de **génération automatique de facture** au check-out
- Pas de **early/late check-in/out** (politique définie mais non lue)
- Pas de **pénalité no-show** (action marque le statut mais ne poste pas la pénalité)
- Pas de **welcome email / SMS** (même si event branché)
- Pas de **satisfaction survey** au check-out
- Pas de **police form** (déclaration touristique légale)
- Pas de **check-in/out partiels** de groupe

→ Tout cela est traité dans **Sprint M2** (~7-8 jours).

---

## Dépendances

- **Bloqué par** : HF1/T11 (idempotency_key folios), HF1/T13 (mapping exceptions) — déjà livrés dans HF1
- **Bloque** : M2 (fonctionnalités hôtelières manquantes)
