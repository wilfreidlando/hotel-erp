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
abstract readonly class DomainEvent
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
