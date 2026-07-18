<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Exceptions;

use RuntimeException;

/**
 * Thrown by {@see \App\Domain\Establishment\Actions\AddHotelToGroupAction}
 * when a chain owner tries to add a hotel beyond the
 * `included_establishments` limit of their current plan.
 *
 * Translated to HTTP 402 Payment Required by
 * {@see \App\Exceptions\Handler::render()} (we use 402 — the
 * accepted semantic for "plan needs to be upgraded" — so the
 * client can render an upsell modal).
 */
final class PlanLimitReachedException extends RuntimeException
{
}
