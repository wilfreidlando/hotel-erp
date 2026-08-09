<?php

declare(strict_types=1);

namespace App\Domain\Identity\Events;

use App\Domain\Identity\Models\Role;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * ADR-0032 — Émis lors d'une mise à jour des permissions d'un rôle
 * (ajout/retrait). Tracé pour audit (D-021 §3 — affinage).
 */
final readonly class RolePermissionsUpdated
{
    use Dispatchable;

    /**
     * @param list<string> $added   slugs ajoutés (devrait toujours être vide — D-021)
     * @param list<string> $removed slugs retirés
     */
    public function __construct(
        public Role $role,
        public array $added,
        public array $removed,
        public string $actor_id,
    ) {}
}
