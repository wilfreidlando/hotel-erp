<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\Role;
use App\Domain\Support\DomainEvent;

/**
 * ADR-0032 — Émis à la création d'un rôle custom par un client
 * (groupe ou établissement). Source du journal d'audit.
 */
final readonly class CustomRoleCreated extends DomainEvent
{
    public function __construct(
        public Role $role,
        public string $actor_id,
    ) {}
}
