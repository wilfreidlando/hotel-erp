<?php

declare(strict_types=1);

namespace App\Domain\Document\Events;

use App\Domain\Document\Models\Document;
use App\Domain\Support\DomainEvent;

/**
 * Émis à chaque consultation ou téléchargement d'un document.
 *
 * Consumé par :
 *  - `DocumentAccessLogRecorder` (déjà in-process dans `RetrieveDocumentAction`)
 *    — l'événement existe pour les intégrations futures (M41, audit dashboard).
 *
 * Pour les consultations **sensibles** (catégorie `contains_pii = true`),
 * l'API appelante doit en plus journaliser le motif (M39-11).
 */
final class DocumentAccessed extends DomainEvent
{
    public function __construct(
        public readonly Document $document,
        public readonly string $versionId,
        public readonly string $action,
        public readonly string $actorId,
        public readonly ?string $reason,
    ) {
        parent::__construct($document->establishment_id);
    }
}
