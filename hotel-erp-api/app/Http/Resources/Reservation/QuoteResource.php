<?php

declare(strict_types=1);

namespace App\Http\Resources\Reservation;

use App\Http\Resources\ApiResource;

/**
 * Wraps the output of {@see \App\Domain\Reservation\Actions\QuoteReservationAction}.
 *
 * The Action returns a plain array; the Resource gives us the
 * stable JSON envelope + the request_id meta required by ADR-0005.
 */
final class QuoteResource extends ApiResource
{
    public function toArray($request): array
    {
        /** @var array<string,mixed> $this */
        return $this->resource;
    }
}
