<?php

declare(strict_types=1);

namespace App\Domain\Support;

/**
 * Base class for domain event listeners.
 *
 * Découvert manquant (chantier M9, 2026-08-20) : `NotifyExistingReservationsOnPause`
 * et `TransitionRoomToCleaningOnTaskStart` étendaient déjà cette classe
 * sans qu'elle existe nulle part dans le dépôt — `Class
 * "App\Domain\Support\BaseListener" not found` en fatal PHP au premier
 * appel, avant même d'atteindre le corps de `handle()`. Cette classe
 * comble le manque avec le socle minimal attendu par ses deux
 * utilisateurs actuels (aucune méthode requise, marqueur de
 * convention).
 *
 * Conventions pour tout listener qui en hérite :
 *   - `handle()` type-hinte exactement un {@see DomainEvent}.
 *   - Le listener s'exécute APRÈS l'écriture en base par l'Action
 *     émettrice ({@see BaseAction::emit()}) — une exception ici ne
 *     doit jamais être le seul mécanisme de contrôle d'une règle
 *     métier bloquante (celle-ci vit dans l'Action, pas ici).
 *   - Tout traitement lourd (courriel, recalcul, appel tiers)
 *     implémente `Illuminate\Contracts\Queue\ShouldQueue` — jamais
 *     dans le thread de la requête.
 *
 * Enregistrement explicite dans `DomainServiceProvider` — aucune
 * découverte automatique dans ce dépôt.
 */
abstract class BaseListener
{
}
