<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Support\DomainEvent;

/**
 * ADR-0032 — Émis à la suppression d'un rôle custom. Avant la
 * suppression, les user_roles qui pointent dessus sont révoqués
 * (event séparé) — cet event marque la fin de vie du rôle.
 */
final class CustomRoleDeleted extends DomainEvent
{
    public function __construct(
        public readonly string $role_id,
        public readonly string $role_slug,
        /** NULL pour un rôle plateforme — périmètre global, sans owner. */
        public readonly ?string $owner_id,
        public readonly string $actor_id,
    ) {}
}
