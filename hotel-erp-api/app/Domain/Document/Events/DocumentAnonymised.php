<?php

declare(strict_types=1);

namespace App\Domain\Document\Events;

use App\Domain\Document\Models\Document;
use App\Domain\Support\DomainEvent;

/**
 * Émis après le commit d'une anonymisation réussie (AnonymiseDocumentAction).
 *
 * Consumé par :
 *  - `NotificationDispatcher` pour informer le DPO qu'une action RGPD
 *    a été traitée (chantier 11 — M41, hors Lot 6).
 */
final class DocumentAnonymised extends DomainEvent
{
    public function __construct(
        public readonly Document $document,
        public readonly string $reason,
        public readonly string $actorId,
    ) {
        parent::__construct($document->establishment_id);
    }
}
