<?php

declare(strict_types=1);

namespace App\Domain\Rate\Exceptions;

use RuntimeException;

/**
 * Module 8 — Thrown when a rate plan lookup fails.
 *
 * Surfaced by the pricing engine and the rate-plan CRUD
 * services. Mapped to HTTP 404 by the global exception
 * handler (NotFoundHttpException-like).
 */
final class RatePlanNotFoundException extends RuntimeException
{
}
