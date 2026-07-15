<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\User;
use App\Domain\Support\DomainEvent;

final class PasswordChanged extends DomainEvent
{
    public function __construct(
        public readonly User $user,
        public readonly string $actorId,
        public readonly bool $forced,
        string $establishmentId = '') {
        parent::__construct($establishmentId);
    }
}