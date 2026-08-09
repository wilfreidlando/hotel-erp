<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\Role;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * ADR-0032 — Émis à la suppression d'un rôle custom. Avant la
 * suppression, les user_roles qui pointent dessus sont révoqués
 * (event séparé) — cet event marque la fin de vie du rôle.
 */
final readonly class CustomRoleDeleted
{
    use Dispatchable;

    public function __construct(
        public string $role_id,
        public string $role_slug,
        public string $owner_establishment_id,
        public string $actor_id,
    ) {}
}
