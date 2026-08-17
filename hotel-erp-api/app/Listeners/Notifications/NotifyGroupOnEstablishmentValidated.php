<?php

declare(strict_types=1);

namespace App\Listeners\Notifications;

use App\Domain\Establishment\Events\EstablishmentValidated;
use App\Domain\Notification\Enums\NotificationType;
use App\Support\Notifications\GroupNotificationDispatcher;

/**
 * SA-É2 (SA-11) — le groupe est notifié quand le Super administrateur
 * approuve un de ses établissements en attente. ADR-0035 : canal
 * groupe, jamais le canal établissement.
 *
 * Volontairement SYNCHRONE (pas de `ShouldQueue`) : `DomainEvent`
 * porte `SerializesModels`, et toute la chaîne d'événements du
 * domaine (~100 classes) hérite de `$establishmentId` en `readonly`
 * depuis la classe de base. `ReflectionProperty::setValue()` (utilisé
 * par `SerializesModels::__unserialize()`) refuse d'initialiser une
 * propriété `readonly` héritée quand la portée réfléchie est la
 * classe fille — `Cannot initialize readonly property
 * DomainEvent::$establishmentId from scope EstablishmentValidated` —
 * constaté en vérification navigateur le 12 août 2026 avec un vrai
 * worker de queue (jamais exercé avant dans cette session ni,
 * vraisemblablement, dans les précédentes — écart systémique
 * probablement présent sur les ~100 autres événements, non traité
 * ici : corriger `DomainEvent` est un chantier à part, hors périmètre
 * SA-É2). L'écriture de cette notification est un DB write unique et
 * bon marché — le contrat synchrone est un choix défendable, pas
 * seulement un contournement.
 */
final class NotifyGroupOnEstablishmentValidated
{
    public function __construct(
        private readonly GroupNotificationDispatcher $dispatcher,
    ) {}

    public function handle(EstablishmentValidated $event): void
    {
        $this->dispatcher->dispatch(
            template: NotificationType::ESTABLISHMENT_VALIDATED,
            groupId: $event->groupId,
            payload: [
                'summary' => sprintf('Établissement « %s » validé.', $event->establishmentName),
                'establishment_id' => $event->establishmentId,
                'establishment_name' => $event->establishmentName,
                'validated_by_user_id' => $event->validatedByUserId,
            ],
            route: '/group/establishments/' . $event->establishmentId,
            severity: 'info',
        );
    }
}
