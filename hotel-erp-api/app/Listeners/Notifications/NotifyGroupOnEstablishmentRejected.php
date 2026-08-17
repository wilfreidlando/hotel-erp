<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Establishment\Events\EstablishmentRejected;
use App\Domain\Notification\Enums\NotificationType;
use App\Support\Notifications\GroupNotificationDispatcher;

/**
 * SA-É2 (SA-11) — « un refus silencieux est un défaut » (processus
 * P2) : ce listener n'est pas optionnel. ADR-0035 : canal groupe.
 *
 * Volontairement SYNCHRONE — voir le commentaire détaillé sur
 * {@see NotifyGroupOnEstablishmentValidated} (écart systémique
 * `DomainEvent`/`SerializesModels`/`readonly`, constaté le 12 août
 * 2026, hors périmètre SA-É2). Ici d'autant plus justifié que SA-11
 * exige que le refus ne reste JAMAIS silencieux — le synchrone
 * garantit que la notification existe avant la fin de la requête,
 * sans dépendre d'un worker de queue.
 */
final class NotifyGroupOnEstablishmentRejected
{
    public function __construct(
        private readonly GroupNotificationDispatcher $dispatcher,
    ) {}

    public function handle(EstablishmentRejected $event): void
    {
        $this->dispatcher->dispatch(
            template: NotificationType::ESTABLISHMENT_REJECTED,
            groupId: $event->groupId,
            payload: [
                'summary' => sprintf('Établissement « %s » refusé : %s', $event->establishmentName, $event->reason),
                'establishment_id' => $event->establishmentId,
                'establishment_name' => $event->establishmentName,
                'reason' => $event->reason,
                'rejected_by_user_id' => $event->rejectedByUserId,
            ],
            route: '/group/establishments/' . $event->establishmentId,
            severity: 'critical',
        );
    }
}
