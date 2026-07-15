<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use RuntimeException;

final class GroupNotFoundException extends RuntimeException
{
    public function __construct(public readonly string $groupId)
    {
        parent::__construct("Group {$groupId} does not exist or is not accessible.");
    }
}
