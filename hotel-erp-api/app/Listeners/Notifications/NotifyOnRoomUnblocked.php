<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Services\EstablishmentRoleResolver;
use App\Domain\Room\Events\RoomUnblocked;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Chantier 16 — Vague 1 (M2-17) : notifier la chaîne de réception
 * qu'une chambre redevendable (M16-8 : après validation technique,
 * ou simple libération administrative).
 *
 * La chaîne de réception doit savoir qu'une chambre du stock
 * vendable a changé d'état pour adapter la planification et
 * l'attribution.
 */
final class NotifyOnRoomUnblocked implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly EstablishmentRoleResolver $roleResolver,
    ) {}

    public function handle(RoomUnblocked $event): void
    {
        $room = $event->room;
        $establishmentId = $room->establishment_id;

        $this->dispatcher->dispatch(
            template: NotificationType::ROOM_UNBLOCKED,
            establishmentId: $establishmentId,
            payload: [
                'user_ids' => $this->roleResolver->userIdsForRoles(
                    $establishmentId,
                    EstablishmentRoleResolver::receptionChain(),
                ),
                'summary' => sprintf(
                    'Chambre %s de nouveau disponible (était %s)',
                    $room->number,
                    $event->previousStatus,
                ),
                'room_id' => $room->id,
                'room_number' => $room->number,
                'previous_status' => $event->previousStatus,
                'severity' => 'info',
            ],
            route: '/rooms/' . $room->id,
            severity: 'info',
        );
    }
}
