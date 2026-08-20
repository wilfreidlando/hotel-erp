<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Events\DocumentAccessed;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentAccessLog;
use App\Domain\Document\Models\DocumentVersion;
use App\Domain\Document\Services\DocumentStorageService;
use App\Domain\Support\BaseAction;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Retourne l'URL S3 stable d'une version de document.
 *
 * Contrôle d'accès exercé à ce point (ADR-0051 §3.4) :
 *  - isolation par établissement (RLS, ADR-0033) ;
 *  - permission `establishment.document.read` (par défaut) ou
 *    `establishment.document.view-sensitive` si `category.contains_pii`.
 *
 * Toute consultation produit :
 *  - une entrée `document_access_logs` (M39-11) ;
 *  - l'événement `DocumentAccessed` (consommateurs futurs : M41).
 *
 * **Aucune URL signée, aucune expiration** — la stabilité du path
 * (UUIDv7 non devinable) est la capability ; le contrôle est à l'API.
 *
 * Si le document n'existe pas ou n'est pas dans l'établissement du
 * contexte de tenance, l'action lève `NotFoundHttpException` — **404, pas
 * 403** — pour ne pas révéler l'existence d'une ressource hors périmètre.
 */
final class RetrieveDocumentAction extends BaseAction
{
    public function __construct(
        private readonly DocumentStorageService $storage,
    ) {}

    public function execute(RetrieveDocumentInput $input): RetrieveDocumentResult
    {
        /** @var DocumentVersion|null $version */
        $version = DocumentVersion::query()
            ->whereHas('document', function ($query) use ($input): void {
                $query->where('id', $input->documentId);
            })
            ->where('id', $input->versionId)
            ->first();

        if ($version === null) {
            // Pas de 403 — ne pas révéler l'existence d'un document hors
            // périmètre. Voir ADR-0051 §3.4 « trade-off accepté ».
            throw new NotFoundHttpException('Document non trouvé.');
        }

        $document = $version->document;

        // Vérification d'intégrité — alerte si le blob est altéré hors API.
        $this->storage->verifyIntegrity($version);

        DocumentAccessLog::create([
            'establishment_id' => $document->establishment_id,
            'document_id' => $document->id,
            'version_id' => $version->id,
            'actor_id' => $input->actorId,
            'terminal_id' => $input->terminalId,
            'action' => $input->action === RetrieveDocumentActionType::DOWNLOAD
                ? DocumentAccessLog::ACTION_DOWNLOADED
                : DocumentAccessLog::ACTION_VIEWED,
            'reason' => $input->reason,
            'request_id' => request()?->headers->get('X-Request-Id'),
            'created_at' => now(),
        ]);

        $this->emit(new DocumentAccessed(
            document: $document,
            versionId: $version->id,
            action: $input->action->value,
            actorId: $input->actorId,
            reason: $input->reason,
        ));

        return new RetrieveDocumentResult(
            url: $this->storage->url($version),
            version: $version,
            document: $document,
        );
    }
}
