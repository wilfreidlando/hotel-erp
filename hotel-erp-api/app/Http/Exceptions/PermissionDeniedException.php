<?php

declare(strict_types=1);

namespace App\Http\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Exception levée par les middlewares / Actions quand l'utilisateur
 * authentifié n'a pas la permission requise.
 *
 * Le bootstrap/app.php l'enveloppe en enveloppe API JSON avec
 * errors[0].code = FORBIDDEN et status 403.
 */
final class PermissionDeniedException extends HttpException
{
    public function __construct(string $permission_slug)
    {
        parent::__construct(
            statusCode: 403,
            message: "Permission '{$permission_slug}' refusée.",
        );
    }
}
