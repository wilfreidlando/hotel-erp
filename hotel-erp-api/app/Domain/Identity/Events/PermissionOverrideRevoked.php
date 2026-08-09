<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\UserRolePermissionOverride;
use App\Domain\Support\DomainEvent;

/**
 * ADR-0032 — Émis à la révocation d'un override. Le retrait devient
 * inactif mais la ligne reste en base (append-only, D-021 §3).
 */
final readonly class PermissionOverrideRevoked extends DomainEvent
{
    public function __construct(
        public UserRolePermissionOverride $override,
        public string $actor_id,
    ) {}
}
