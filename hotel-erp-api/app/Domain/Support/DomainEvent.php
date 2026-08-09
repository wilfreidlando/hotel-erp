<?php

declare(strict_types=1);

namespace App\Domain\Support;

use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Base class for all domain events. Domain events are how bounded
 * contexts communicate with each other. They:
 *
 *   - Are emitted by an Action AFTER the database write.
 *   - Carry just enough context for listeners to react without a
 *     fresh query (the affected entity is serialized).
 *   - Are dispatched through Laravel's event system; heavy listeners
 *     must be queued (use ShouldQueue).
 *   - Are named in the past tense, in PascalCase, singular:
 *     ReservationCreated, GuestCheckedIn, RoomStatusChanged.
 *
 * Every listener that does heavy work (email, recompute, third-party
 * call) MUST implement ShouldQueue — never block the request thread.
 */
// Note du 9 août 2026 (audit chantier 7) : ce fichier a brièvement
// porté `abstract readonly class` (commit 66e741e, pour les 5
// événements RBAC de l'ADR-0032). Cela cassait en fatal PHP la
// quasi-totalité des ~100 autres événements du domaine (réservation,
// facturation, housekeeping, stocks, etc.) qui étendent cette classe
// sans être eux-mêmes déclarés `readonly` — PHP interdit qu'une
// classe non-readonly hérite d'une classe readonly. La réciproque
// est également vraie (vérifié empiriquement) : une classe readonly
// ne peut PAS non plus étendre une classe non-readonly. Le PHP RFC
// exige que toute la chaîne d'héritage partage le même statut
// readonly. Fixé en gardant cette base non-readonly (immuabilité
// obtenue au niveau de chaque propriété, voir `$establishmentId`
// ci-dessous) et en retirant `readonly` des 5 classes d'événement
// RBAC, où chaque propriété promue porte désormais `readonly`
// individuellement — même garantie d'immuabilité, compatible avec
// une base non-readonly.
abstract class DomainEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly string $establishmentId,
    ) {
    }

    /**
     * Convenience factory: dispatch with the current establishment
     * pulled from the TenancyContext.
     */
    public static function dispatchNow(mixed ...$args): static
    {
        $context = app(TenancyContext::class);
        $instance = new static(...$args, establishmentId: $context->currentEstablishmentId() ?? '');

        event($instance);

        return $instance;
    }
}
