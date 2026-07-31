# Sprint C2 — M10 Distribution multicanale

> **Phase** : C (Modules manquants) Pas Urgent ni bloquand on saute passe a C3
> **Effort** : 8 jours-homme
> **Module CDC** : M10 (Distribution multicanale / Channel Manager)
> **Dépendances** : A ✅, B ✅ (a besoin de rate plans stables)
> **Status** : ⬜ Pending

## Objectif

Construire le Channel Manager (M10) : permet de distribuer les chambres sur Booking.com, Expedia, Airbnb, et de recevoir les réservations de ces canaux.

## Tâches

### C2.1 — Bounded context `Distribution` (1 h)

Structure :
```
app/Domain/Distribution/
├── Models/
│   ├── Channel.php              # Booking, Expedia, Airbnb, etc.
│   ├── ChannelListing.php       # Annonce (chambre + rate plan + channel)
│   ├── ChannelSync.php          # Log de sync (sent, received, conflicts)
│   └── ChannelMapping.php       # Mapping IDs hôtel ↔ IDs OTA
├── Actions/
│   ├── CreateChannelListingAction.php
│   ├── PushAvailabilityAction.php
│   ├── PushRatesAction.php
│   ├── ReceiveReservationAction.php
│   └── ResolveSyncConflictAction.php
├── Events/
│   ├── ChannelListingCreated.php
│   ├── ChannelSyncCompleted.php
│   └── ChannelReservationReceived.php
└── Exceptions/
    └── ChannelMappingMismatchException.php
```

### C2.2 — Migration `channels` + `channel_listings` + `channel_syncs` (1 h)

Tables avec RLS + index `(establishment_id, channel_id)` + Lamport.

### C2.3 — Channels supportés (3 h)

Pour chaque canal OTA (Booking, Expedia, Airbnb), créer un connecteur dans `app/Support/Integration/Connectors/` :
- `BookingComConnector.php`
- `ExpediaConnector.php`
- `AirbnbConnector.php`

Chaque connecteur implémente `ChannelConnectorInterface` :
```php
interface ChannelConnectorInterface
{
    public function testConnection(): bool;
    public function pushAvailability(ChannelListing $listing, DateRange $range, int $availableRooms): void;
    public function pushRates(ChannelListing $listing, DateRange $range, Money $rate): void;
    public function fetchReservations(DateRange $range): array;
    public function acknowledgeReservation(ChannelReservation $reservation): void;
}
```

Pour V1 : simuler les appels (mock HTTP) — vraies intégrations Phase 2.

### C2.4 — UI Channel Manager (2 h)

Page `/(backoffice)/distribution/page.tsx` :
- Liste des channels configurés (avec statut connexion)
- Liste des listings par chambre × channel × rate plan
- Boutons "Push availability", "Push rates", "Receive reservations"
- Log des syncs

### C2.5 — Webhooks entrants (1 h)

Endpoints pour recevoir les webhooks des OTA :
- `POST /webhooks/booking-com/reservations`
- `POST /webhooks/expedia/reservations`
- `POST /webhooks/airbnb/reservations`

Validation signature + idempotency.

## Quality gates + commits standards (cf. autres sprints).

## Critère d'acceptation

- ✅ Channels Booking, Expedia, Airbnb configurables
- ✅ Push availability + rates fonctionnels (simulés)
- ✅ Réception de réservations OTA → création réservation locale
- ✅ UI de gestion complète
- ✅ 0 régression