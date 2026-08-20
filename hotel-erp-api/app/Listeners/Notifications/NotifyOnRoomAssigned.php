<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Services\EstablishmentRoleResolver;
use App\Domain\Room\Events\RoomAssignedToReservation;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Chantier 16 — Vague 1 (M2-17) : notifier la chaîne de réception
 * ET la gouvernante qu'une chambre est désormais occupée.
 *
 * - Réception : confirmation d'attribution (utile pour la main
 *   courante — qui dort où).
 * - Gouvernante : signal d'arrivée imminente, à intégrer au
 *   planning de nettoyage (la chambre passera en `CLEANING_IN_PROGRESS`
 *   au check-out, Chantier 17 Vague 2).
 */
final class NotifyOnRoomAssigned implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly EstablishmentRoleResolver $roleResolver,
    ) {}

    public function handle(RoomAssignedToReservation $event): void
    {
        $room = $event->room;
        $establishmentId = $room->establishment_id;

        $targets = array_values(array_unique(array_merge(
            EstablishmentRoleResolver::receptionChain(),
            EstablishmentRoleResolver::housekeepingChain(),
        )));

        $this->dispatcher->dispatch(
            template: NotificationType::ROOM_ASSIGNED,
            establishmentId: $establishmentId,
            payload: [
                'user_ids' => $this->roleResolver->userIdsForRoles($establishmentId, $targets),
                'summary' => sprintf(
                    'Chambre %s attribuée à la réservation %s',
                    $room->number,
                    substr($event->reservationId, 0, 8),
                ),
                'room_id' => $room->id,
                'room_number' => $room->number,
                'reservation_id' => $event->reservationId,
                'severity' => 'info',
            ],
            route: '/reservations/' . $event->reservationId,
            severity: 'info',
        );
    }
}
