<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Services\EstablishmentRoleResolver;
use App\Domain\Room\Events\RoomBlocked;
use App\Support\Notifications\GroupNotificationDispatcher;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Chantier 16 — Vague 1 (M2-17) : notifier la chaîne de réception
 * qu'une chambre est désormais non-vendable.
 *
 * Sans cette notification, un réceptionniste peut attribuer une
 * chambre bloquée par habitude (M2-10 défendu côté code, mais
 * sans signal visible côté opérateur). Le couplage applicatif
 * (Room::assertAssignable) protège l'invariant, mais le réceptionniste
 * doit aussi **voir** le blocage pour adapter son comportement.
 *
 * Cible : chaîne de réception (chef de réception, réceptionniste,
 * night-auditor, directeur) — tous doivent savoir qu'une chambre
 * de leur périmètre est hors stock.
 *
 * Référence : audit M2×M41 du 17 août 2026, écart S1.
 */
final class NotifyOnRoomBlocked implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly EstablishmentRoleResolver $roleResolver,
    ) {}

    public function handle(RoomBlocked $event): void
    {
        $room = $event->room;
        $establishmentId = $room->establishment_id;

        $this->dispatcher->dispatch(
            template: NotificationType::ROOM_BLOCKED,
            establishmentId: $establishmentId,
            payload: [
                'user_ids' => $this->roleResolver->userIdsForRoles(
                    $establishmentId,
                    EstablishmentRoleResolver::receptionChain(),
                ),
                'summary' => sprintf(
                    'Chambre %s indisponible — %s',
                    $room->number,
                    $event->reason ?? 'blocage opérationnel',
                ),
                'room_id' => $room->id,
                'room_number' => $room->number,
                'reason' => $event->reason,
                'blocked_until' => $event->blockedUntil?->format('Y-m-d'),
                'severity' => 'warning',
            ],
            route: '/rooms/' . $room->id,
            severity: 'warning',
        );
    }
}
