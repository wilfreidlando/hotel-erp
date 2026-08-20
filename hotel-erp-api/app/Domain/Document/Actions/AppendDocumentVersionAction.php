<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Events\DocumentStored;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentAccessLog;
use App\Domain\Document\Models\DocumentVersion;
use App\Domain\Document\Services\DocumentStorageService;
use App\Domain\Support\BaseAction;

/**
 * Ajoute une nouvelle version à un document existant.
 *
 * Une "correction" sur un document ne se fait jamais en modifiant la
 * version existante — `document_versions` est append-only (ADR-0054). Le
 * code métier doit créer une nouvelle version, l'ancienne étant
 * conservée (M39-10, P8).
 *
 * Le `version_number` est calculé en transaction (`lockForUpdate` sur
 * la table parente) pour éviter les courses.
 */
final class AppendDocumentVersionAction extends BaseAction
{
    public function __construct(
        private readonly DocumentStorageService $storage,
    ) {}

    public function execute(AppendDocumentVersionInput $input): DocumentVersion
    {
        return $this->transaction(function () use ($input): DocumentVersion {
            /** @var Document $document */
            $document = Document::query()
                ->where('id', $input->documentId)
                ->lockForUpdate()
                ->firstOrFail();

            $nextNumber = (int) DocumentVersion::query()
                ->where('document_id', $document->id)
                ->max('version_number') + 1;

            $version = $this->storage->create(
                document: $document,
                versionNumber: $nextNumber,
                file: $input->file,
                createdBy: $input->actorId,
                isEncrypted: $document->category->contains_pii,
            );

            $document->current_version_id = $version->id;
            $document->save();

            DocumentAccessLog::create([
                'establishment_id' => $document->establishment_id,
                'document_id' => $document->id,
                'version_id' => $version->id,
                'actor_id' => $input->actorId,
                'terminal_id' => $input->terminalId,
                'action' => DocumentAccessLog::ACTION_STORED,
                'reason' => $input->reason,
                'request_id' => request()?->headers->get('X-Request-Id'),
                'created_at' => now(),
            ]);

            $this->emit(new DocumentStored(
                document: $document,
                version: $version,
                actorId: $input->actorId,
            ));

            return $version;
        });
    }
}
