<?php

declare(strict_types=1);

namespace App\Domain\Rate\Exceptions;

use RuntimeException;

/**
 * Module 8 — Thrown when a rate plan's validity window is
 * inconsistent (e.g. valid_to < valid_from, valid_from
 * in the past for a future-only plan, min_stay > max_stay,
 * min_advance_days > max_advance_days).
 *
 * Surfaces at the action layer (CreateRatePlan, UpdateRatePlan)
 * and at the booking-engine layer when the engine refuses to
 * evaluate a malformed plan.
 */
final class InvalidRatePeriodException extends RuntimeException
{
}
