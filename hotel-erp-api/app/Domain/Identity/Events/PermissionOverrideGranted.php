<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\UserRolePermissionOverride;
use App\Domain\Support\DomainEvent;

/**
 * ADR-0032 — Émis lors d'un retrait de permission par utilisateur
 * (D-021 §3). Source du journal d'audit.
 */
final class PermissionOverrideGranted extends DomainEvent
{
    public function __construct(
        public readonly UserRolePermissionOverride $override,
        public readonly string $actor_id,
    ) {}
}
