<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use RuntimeException;

/**
 * Thrown by {@see \App\Domain\Identity\Actions\VendorStaffAction}
 * when a vendor-team operation cannot proceed (e.g. self-revoke,
 * promoting an already-platform user, etc.). Translated to a
 * 422 Unprocessable Entity response.
 */
final class VendorStaffOperationException extends RuntimeException
{
}
