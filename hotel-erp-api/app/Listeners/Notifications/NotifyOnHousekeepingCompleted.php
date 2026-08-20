<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Services\EstablishmentRoleResolver;
use App\Domain\Room\Events\HousekeepingCompleted;
use App\Support\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Chantier 16 — Vague 1 (M2-17) : notifier la chaîne de réception
 * qu'une chambre est désormais propre et prête à être attribuée.
 *
 * Pourquoi la réception et pas la gouvernante : l'agent qui vient
 * de terminer le ménage est sur place, c'est un fait qu'il a
 * produit lui-même. La réception, en revanche, doit savoir
 * immédiatement qu'une chambre de son stock est de nouveau
 * vendable — c'est l'optimisation du time-to-sell qui compte
 * en exploitation.
 *
 * ⚠ À distinguer de `HOUSEKEEPING_TASK_COMPLETED` (M15) qui
 * notifie la **tâche** (assignée, vue côté gouvernante), pas
 * la **chambre** (vue côté réception).
 */
final class NotifyOnHousekeepingCompleted implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly EstablishmentRoleResolver $roleResolver,
    ) {}

    public function handle(HousekeepingCompleted $event): void
    {
        $room = $event->room;
        $establishmentId = $room->establishment_id;

        $this->dispatcher->dispatch(
            template: NotificationType::HOUSEKEEPING_COMPLETED,
            establishmentId: $establishmentId,
            payload: [
                'user_ids' => $this->roleResolver->userIdsForRoles(
                    $establishmentId,
                    EstablishmentRoleResolver::receptionChain(),
                ),
                'summary' => sprintf(
                    'Chambre %s nettoyée et prête (%u min)',
                    $room->number,
                    $event->actualMinutes ?? 0,
                ),
                'room_id' => $room->id,
                'room_number' => $room->number,
                'actual_minutes' => $event->actualMinutes,
                'severity' => 'info',
            ],
            route: '/rooms/' . $room->id,
            severity: 'info',
        );
    }
}
