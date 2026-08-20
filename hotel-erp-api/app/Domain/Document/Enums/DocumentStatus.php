<?php

declare(strict_types=1);

namespace App\Domain\Document\Enums;

/**
 * Cycle de vie d'un document (M39).
 *
 * Les transitions sont explicites et journalisées. Aucune suppression, jamais —
 * cf. ADR-0052 §3.4 (D-068).
 */
enum DocumentStatus: string
{
    case ACTIVE = 'active';
    case ARCHIVED = 'archived';

    public function isTerminal(): bool
    {
        return $this === self::ARCHIVED;
    }
}
