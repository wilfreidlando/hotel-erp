<?php

declare(strict_types=1);

namespace App\Domain\Room\Exceptions;

use RuntimeException;

final class InvalidRoomStatusTransitionException extends RuntimeException
{
}
