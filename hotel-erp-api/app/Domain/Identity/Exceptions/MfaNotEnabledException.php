<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

/**
 * Thrown when an action is called on a user that has no MFA
 * setup in progress (e.g. VerifyMfaSetupAction called without
 * a prior EnableMfaAction).
 */
final class MfaNotEnabledException extends RuntimeException
{
}
