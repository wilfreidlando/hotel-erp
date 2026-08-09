<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\Role;
use App\Domain\Support\DomainEvent;

/**
 * ADR-0032 — Émis lors d'une mise à jour des permissions d'un rôle
 * (ajout/retrait). Tracé pour audit (D-021 §3 — affinage).
 */
final class RolePermissionsUpdated extends DomainEvent
{
    /**
     * @param list<string> $added   slugs ajoutés (devrait toujours être vide — D-021)
     * @param list<string> $removed slugs retirés
     */
    public function __construct(
        public readonly Role $role,
        public readonly array $added,
        public readonly array $removed,
        public readonly string $actor_id,
    ) {}
}
