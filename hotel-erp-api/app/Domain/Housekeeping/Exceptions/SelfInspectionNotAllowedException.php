<?php

declare(strict_types=1);

namespace App\Domain\Housekeeping\Exceptions;

use RuntimeException;

/**
 * Chantier 24 — M15-É7 (règle A10) : l'agent qui a exécuté le
 * nettoyage ne valide jamais sa propre inspection.
 */
final class SelfInspectionNotAllowedException extends RuntimeException
{
    public function __construct(
        public readonly string $taskId,
        public readonly string $actorId,
    ) {
        parent::__construct(sprintf(
            "Task '%s' cannot be inspected by user '%s': the agent who cleaned a room never validates "
            . 'their own inspection.',
            $taskId,
            $actorId,
        ));
    }
}
