<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Events\DocumentAnonymised;
use App\Domain\Document\Exceptions\DocumentNotAnonymisableException;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentAccessLog;
use App\Domain\Document\Models\DocumentVersion;
use App\Domain\Document\Services\DocumentStorageService;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Str;

/**
 * Anonymise un document : insère une version sentinel `[REDACTÉ]`,
 * journalise l'opération, conserve la trace.
 *
 * Conformément à ADR-0052 §3.1 et ADR-0054 (immutabilité de
 * `document_versions`) :
 *  - Les versions historiques restent **immuables** (pas d'UPDATE sur
 *    `document_versions`). Une nouvelle **version sentinel** est
 *    insérée, et devient la `current_version_id` du document.
 *  - Catégories **non anonymisables** (ex. `invoice`, obligation
 *    comptable — M39-9, M4-26) : l'anonymisation est **refusée**.
 *
 * L'opération est **idempotente** : un second appel sur un document déjà
 * anonymisé est un no-op tracé.
 *
 * Aucune suppression physique de ligne — P8.
 */
final class AnonymiseDocumentAction extends BaseAction
{
    private const ANONYMISATION_SENTINEL_TEMPLATE = '[REDACTED — document anonymised on %s per RGPD request]';

    public function __construct(
        private readonly DocumentStorageService $storage,
    ) {}

    public function execute(AnonymiseDocumentInput $input): Document
    {
        return $this->transaction(function () use ($input): Document {
            /** @var Document $document */
            $document = Document::query()
                ->where('id', $input->documentId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($document->is_anonymised) {
                DocumentAccessLog::create([
                    'establishment_id' => $document->establishment_id,
                    'document_id' => $document->id,
                    'version_id' => null,
                    'actor_id' => $input->actorId,
                    'terminal_id' => $input->terminalId,
                    'action' => DocumentAccessLog::ACTION_ANONYMISED_ALREADY,
                    'reason' => $input->reason,
                    'request_id' => request()?->headers->get('X-Request-Id'),
                    'created_at' => now(),
                ]);

                return $document;
            }

            $category = $document->category;

            if (! $category->is_anonymisable) {
                throw DocumentNotAnonymisableException::forCategory($category->code);
            }

            $sentinel = sprintf(
                self::ANONYMISATION_SENTINEL_TEMPLATE,
                now()->toDateString(),
            );

            $now = now();
            $sentinelVersionId = (string) Str::uuid();
            $sentinelPath = sprintf(
                'documents/%s/%s/%s/blob',
                $document->establishment_id,
                $document->id,
                $sentinelVersionId,
            );

            $this->storage->disk()->put($sentinelPath, $sentinel, [
                'ContentType' => 'text/plain',
                'Metadata' => [
                    'establishment-id' => $document->establishment_id,
                    'document-id' => $document->id,
                    'version-id' => $sentinelVersionId,
                    'mime-type' => 'text/plain',
                    'is-anonymised-sentinel' => 'true',
                    'uploaded-by' => $input->actorId,
                    'uploaded-at' => $now->toIso8601String(),
                ],
            ]);

            $nextNumber = ((int) DocumentVersion::query()
                ->where('document_id', $document->id)
                ->max('version_number')) + 1;

            DocumentVersion::create([
                'id' => $sentinelVersionId,
                'document_id' => $document->id,
                'version_number' => $nextNumber,
                'storage_key' => $sentinelPath,
                'checksum_sha256' => hash('sha256', $sentinel),
                'mime_type' => 'text/plain',
                'size_bytes' => strlen($sentinel),
                'is_encrypted' => false,
                'is_anonymised' => true,
                'created_by' => $input->actorId,
                'created_at' => $now,
            ]);

            // Mise à jour du document parent — UPDATE sur `documents` autorisé.
            $document->is_anonymised = true;
            $document->anonymised_at = $now;
            $document->anonymisation_reason = $input->reason;
            $document->anonymised_by = $input->actorId;
            $document->current_version_id = $sentinelVersionId;
            $document->save();

            DocumentAccessLog::create([
                'establishment_id' => $document->establishment_id,
                'document_id' => $document->id,
                'version_id' => $sentinelVersionId,
                'actor_id' => $input->actorId,
                'terminal_id' => $input->terminalId,
                'action' => DocumentAccessLog::ACTION_ANONYMISED,
                'reason' => $input->reason,
                'request_id' => request()?->headers->get('X-Request-Id'),
                'created_at' => $now,
            ]);

            $this->emit(new DocumentAnonymised(
                document: $document,
                reason: $input->reason,
                actorId: $input->actorId,
            ));

            return $document;
        });
    }
}
