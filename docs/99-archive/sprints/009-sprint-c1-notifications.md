# Sprint C1 — M41 Centre de Notifications

> **Phase** : C (Modules manquants)
> **Effort** : 5 jours-homme
> **Module CDC** : M41 (Centre de notifications)
> **Dépendances** : A ✅
> **Status** : ⬜ Pending

## Objectif

Construire le centre de notifications (M41). Tous les events sont déjà émis (110+ events) mais rien ne les consomme. Cette sprint crée :
- `Notification` model (persisté en DB)
- `NotificationDispatcher` (service centralisé)
- `NotificationController` + UI centre de notifications
- Listeners qui transforment les events en notifications

## Tâches

### C1.1 — Migration `notifications` (0.5 h)

Table `notifications` : id, establishment_id, user_id, type (RESERVATION_CREATED, MAINTENANCE_OPENED, STOCK_LOW, etc.), title, body, payload (JSON), read_at, timestamps, RLS.

### C1.2 — Modèle `Notification` (0.5 h)

`hotel-erp-api/app/Domain/Notification/Models/Notification.php` + enum `NotificationType`.

### C1.3 — `NotificationDispatcher` (1 h)

`hotel-erp-api/app/Support/Notifications/NotificationDispatcher.php` (cf. ADR-0006) :
```php
public function dispatch(string $userId, NotificationType $type, string $title, string $body, array $payload = []): Notification
{
    return Notification::create([
        'establishment_id' => current_establishment_id(),
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'body' => $body,
        'payload' => $payload,
    ]);
}
```

### C1.4 — Listeners (1.5 h)

`hotel-erp-api/app/Listeners/Notifications/` :
- `NotifyOnReservationCreated.php` → notifier réception
- `NotifyOnMaintenanceOpened.php` → notifier technique
- `NotifyOnStockLevelLow.php` → notifier manager
- `NotifyOnCheckInCompleted.php` → notifier housekeeping
- `NotifyOnPaymentReceived.php` → notifier comptabilité
- `NotifyOnFolioClosed.php` → notifier manager

Enregistrer dans `app/Providers/DomainServiceProvider.php`.

### C1.5 — `NotificationController` (0.5 h)

Endpoints :
- `GET /notifications` (list, paginated, filter read/unread)
- `POST /notifications/{id}/read` (mark as read)
- `POST /notifications/read-all`

### C1.6 — UI centre de notifications (1 h)

- Backend : `packages/api-client/src/modules/notifications.ts`
- Frontend : `apps/app/src/features/notifications/presentation/`
- Badge dans la topbar (compteur non-lus)
- Page `/notifications` avec liste + filtres

## Quality gates

```bash
cd hotel-erp-api
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
php artisan test --parallel --coverage --min=80

cd ../hotel-erp-web/apps/app
pnpm lint && pnpm typecheck && pnpm test && pnpm build
```

## Commits

```
feat(notifications): create notifications table and model

Refs: docs/sprints/009-sprint-c1-notifications.md
```

```
feat(notifications): implement NotificationDispatcher with template inversion (ADR-0006)

Refs: docs/sprints/009-sprint-c1-notifications.md
```

```
feat(notifications): wire 6 listeners for key domain events

Refs: docs/sprints/009-sprint-c1-notifications.md
```

```
feat(notifications): add GET /notifications + mark-read endpoints

Refs: docs/sprints/009-sprint-c1-notifications.md
```

```
feat(frontend): add notifications center UI + unread badge in topbar

Refs: docs/sprints/009-sprint-c1-notifications.md
```

## Critère d'acceptation

- ✅ 6 events métier génèrent des notifications
- ✅ Centre de notifications accessible avec compteurs
- ✅ Mark as read fonctionnel
- ✅ Badges dans topbar en temps réel (Reverb)
- ✅ 0 régression