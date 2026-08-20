<?php

declare(strict_types=1);

namespace App\Domain\Document\Events;

use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentVersion;
use App\Domain\Support\DomainEvent;

/**
 * Émis après le commit d'une dépose de document (StoreDocumentAction).
 *
 * Consumé par :
 *  - `StorageQuotaListener` → recompute `StorageQuotaService` (M7) ;
 *  - `NotificationDispatcher` si la catégorie exige une information au DPO.
 */
final class DocumentStored extends DomainEvent
{
    public function __construct(
        public readonly Document $document,
        public readonly DocumentVersion $version,
        public readonly string $actorId,
    ) {
        parent::__construct($document->establishment_id);
    }
}
