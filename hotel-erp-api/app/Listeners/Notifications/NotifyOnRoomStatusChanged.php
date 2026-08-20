<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Services\EstablishmentRoleResolver;
use App\Domain\Room\Events\RoomStatusChanged;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Chantier 16 — Vague 1 (M2-17) : notifier la gouvernance des
 * transitions de statut d'une chambre — mais **uniquement les
 * transitions opérationnellement significatives**.
 *
 * On évite le spam en filtrant les transitions à fort volume
 * (toutes les transitions mineures — ménage qui passe de vacant_dirty
 * à cleaning_in_progress — remontent déjà par les listeners
 * dédiés). Seules les transitions qui affectent la **disponibilité
 * commerciale** sont notifiées.
 */
final class NotifyOnRoomStatusChanged implements ShouldQueue
{
    public string $queue = 'notifications';

    /** Statuts qui ne sont **pas** des notifications supplémentaires (déjà couvertes). */
    private const QUIET_STATUSES = [
        'cleaning_in_progress', // transition interne ménage, pas une notification
    ];

    /** Statuts qui ne sont **pas vendables** — toujours notifier. */
    private const ALERT_STATUSES = [
        'blocked',
        'out_of_service',
        'out_of_order',
    ];

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly EstablishmentRoleResolver $roleResolver,
    ) {}

    public function handle(RoomStatusChanged $event): void
    {
        // Filtre 1 : on ne notifie pas les transitions internes
        // (ménage, états transitoires). Ces transitions sont
        // capturées par les listeners `RoomBlocked`,
        // `RoomUnblocked`, `HousekeepingCompleted` selon le cas.
        if (in_array($event->newStatus, self::QUIET_STATUSES, true)) {
            return;
        }

        // Filtre 2 : on ne notifie que les transitions qui affectent
        // la **disponibilité commerciale**. Le passage de vacant_clean
        // à vacant_inspected n'est pas une alerte — l'inverse
        // (vacant_inspected vers vacant_clean) non plus. Mais
        // toute transition vers un statut d'indisponibilité
        // (BLOCKED, OUT_OF_SERVICE, OUT_OF_ORDER) est notifiée.
        $isAlert = in_array($event->newStatus, self::ALERT_STATUSES, true);

        // Le passage vers OCCUPIED_CLEAN (arrivée client) est
        // déjà couvert par `NotifyOnRoomAssigned` (déclenché
        // par l'attribution). On ne double pas.
        if ($event->newStatus === 'occupied_clean') {
            return;
        }

        $room = $event->room;
        $establishmentId = $room->establishment_id;

        $this->dispatcher->dispatch(
            template: NotificationType::ROOM_STATUS_CHANGED,
            establishmentId: $establishmentId,
            payload: [
                'user_ids' => $this->roleResolver->userIdsForRoles(
                    $establishmentId,
                    EstablishmentRoleResolver::housekeepingChain(),
                ),
                'summary' => sprintf(
                    'Chambre %s : %s → %s',
                    $room->number,
                    $event->previousStatus,
                    $event->newStatus,
                ),
                'room_id' => $room->id,
                'room_number' => $room->number,
                'previous_status' => $event->previousStatus,
                'new_status' => $event->newStatus,
                'reason' => $event->reason,
                'severity' => $isAlert ? 'warning' : 'info',
            ],
            route: '/rooms/' . $room->id,
            severity: $isAlert ? 'warning' : 'info',
        );
    }
}
