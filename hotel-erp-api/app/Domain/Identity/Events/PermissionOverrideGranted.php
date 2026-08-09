<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\UserRolePermissionOverride;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * ADR-0032 — Émis lors d'un retrait de permission par utilisateur
 * (D-021 §3). Source du journal d'audit.
 */
final readonly class PermissionOverrideGranted
{
    use Dispatchable;

    public function __construct(
        public UserRolePermissionOverride $override,
        public string $actor_id,
    ) {}
}
