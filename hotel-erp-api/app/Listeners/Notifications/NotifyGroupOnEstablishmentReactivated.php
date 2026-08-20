<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Establishment\Events\EstablishmentReactivated;
use App\Domain\Notification\Enums\NotificationType;
use App\Support\Notifications\GroupNotificationDispatcher;

/**
 * Chantier 16 — Outillage M1 (M1-15 : réouverture automatique).
 *
 * Le groupe est notifié quand un de ses établissements redevient
 * actif — qu'il s'agisse d'une action manuelle ou de la commande
 * planifiée `establishments:reactivate-paused` (actorId
 * `system:scheduler`). ADR-0035 : canal groupe, jamais le canal
 * établissement.
 */
final class NotifyGroupOnEstablishmentReactivated
{
    public function __construct(
        private readonly GroupNotificationDispatcher $dispatcher,
    ) {}

    public function handle(EstablishmentReactivated $event): void
    {
        $this->dispatcher->dispatch(
            template: NotificationType::ESTABLISHMENT_REACTIVATED,
            groupId: $event->establishment->group_id,
            payload: [
                'summary' => sprintf(
                    'Établissement « %s » réouvert%s.',
                    $event->establishment->name,
                    $event->actorId === 'system:scheduler' ? ' automatiquement' : '',
                ),
                'establishment_id' => $event->establishment->id,
                'establishment_name' => $event->establishment->name,
                'actor_id' => $event->actorId,
                'reopen_at' => $event->establishment->reopen_at?->toIso8601String(),
            ],
            route: '/group/establishments/' . $event->establishment->id,
            severity: 'info',
        );
    }
}
