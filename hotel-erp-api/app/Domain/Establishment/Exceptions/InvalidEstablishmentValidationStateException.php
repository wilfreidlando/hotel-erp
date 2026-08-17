<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Exceptions;

use RuntimeException;

/**
 * SA-É2 — levée quand on tente de valider ou refuser un établissement
 * qui n'est pas `pending_validation` (déjà tranché, ou jamais soumis).
 */
final class InvalidEstablishmentValidationStateException extends RuntimeException
{
}
