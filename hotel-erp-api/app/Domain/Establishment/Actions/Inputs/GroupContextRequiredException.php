<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use RuntimeException;

/**
 * Thrown by `*Input::fromRequest()` factories (établissement, marque, …)
 * when no group context can be resolved from the request. The exception
 * handler in `bootstrap/app.php` maps it to a 422 with code `GROUP_REQUIRED`.
 */
final class GroupContextRequiredException extends RuntimeException
{
    public function __construct(string $operation = 'to create an establishment')
    {
        parent::__construct("A group context is required {$operation}. Provide X-Group-Id or assign the user to a group.");
    }
}
