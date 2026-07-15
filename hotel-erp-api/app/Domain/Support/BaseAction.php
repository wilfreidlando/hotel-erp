<?php

declare(strict_types=1);

namespace App\Domain\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Base class for all business actions. An Action is a single-purpose
 * class with one public `execute()` method that encapsulates one
 * business use case.
 *
 * Conventions:
 *   - The Action is the only place that mutates state.
 *   - The Action emits a domain event after the database write
 *     (so listeners can fan out without re-querying).
 *   - The Action wraps its work in a database transaction.
 *   - The Action takes its dependencies via the constructor (no
 *     facades, no static calls to business services).
 *   - The Action is unit-testable in isolation: no HTTP, no DB
 *     seeding, no environment assumptions.
 *
 * Example:
 *
 *   final class CreateEstablishmentAction extends BaseAction
 *   {
 *       public function __construct(
 *           private readonly Group $group,
 *           private readonly ?Brand $brand,
 *       ) {}
 *
 *       public function execute(NewEstablishmentDTO $dto): Establishment
 *       {
 *           return $this->transaction(function () use ($dto) {
 *               $establishment = Establishment::create([...]);
 *               $this->emit(new EstablishmentCreated($establishment));
 *               return $establishment;
 *           });
 *       }
 *   }
 */
abstract class BaseAction
{
    /**
     * Run the given callback inside a database transaction.
     * If the callback throws, the transaction is rolled back.
     */
    protected function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    /**
     * Dispatch a domain event. Use this in Actions (not `event()`),
     * so the dispatch is traceable to the action layer.
     */
    protected function emit(object $event): void
    {
        if (! $event instanceof DomainEvent) {
            throw new RuntimeException(sprintf(
                'Domain events must extend %s, got %s.',
                DomainEvent::class,
                $event::class
            ));
        }

        event($event);
    }
}
