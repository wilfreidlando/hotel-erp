<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Enums\DocumentStatus;
use App\Domain\Document\Events\DocumentStored;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentAccessLog;
use App\Domain\Document\Models\DocumentCategory;
use App\Domain\Document\Services\DocumentStorageService;
use App\Domain\Support\BaseAction;

/**
 * Dépose un nouveau document et sa première version.
 *
 * Le contenu binaire est uploadé sur S3 (cf. ADR-0051), le checksum
 * SHA-256 calculé, et les invariants d'intégrité stockés. La trace
 * d'audit `DocumentAccessLog(action='stored')` est écrite en append-only
 * (M39-11).
 *
 * L'événement `DocumentStored` est émis pour le quota et les notifications.
 */
final class StoreDocumentAction extends BaseAction
{
    public function __construct(
        private readonly DocumentStorageService $storage,
    ) {}

    public function execute(StoreDocumentInput $input): Document
    {
        return $this->transaction(function () use ($input): Document {
            $category = DocumentCategory::query()
                ->where('code', $input->categoryCode->value)
                ->firstOrFail();

            if (! $category->allowsOwnerType($input->ownerType)) {
                throw new \DomainException(sprintf(
                    'La catégorie %s n\'accepte pas le type d\'owner %s.',
                    $category->code,
                    $input->ownerType->value,
                ));
            }

            $document = Document::create([
                'establishment_id' => $input->establishmentId,
                'category_id' => $category->id,
                'owner_type' => $input->ownerType->value,
                'owner_id' => $input->ownerId,
                'title' => $input->title,
                'status' => DocumentStatus::ACTIVE->value,
            ]);

            $version = $this->storage->create(
                document: $document,
                versionNumber: 1,
                file: $input->file,
                createdBy: $input->actorId,
                isEncrypted: $category->contains_pii,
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
                'reason' => null,
                'request_id' => request()?->headers->get('X-Request-Id'),
                'created_at' => now(),
            ]);

            $this->emit(new DocumentStored(
                document: $document,
                version: $version,
                actorId: $input->actorId,
            ));

            return $document;
        });
    }
}
