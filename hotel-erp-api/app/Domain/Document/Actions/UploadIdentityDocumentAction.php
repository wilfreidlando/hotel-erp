<?php

declare(strict_types=1);

namespace App\Domain\Document\Actions;

use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Models\Document;
use App\Domain\Support\BaseAction;

/**
 * Upload d'une pièce d'identité scannée — variante spécialisée de
 * `StoreDocumentAction` qui force la catégorie `identity_document` et
 * le flag PII (`contains_pii = true` côté catégorie).
 *
 * Cette action existe pour deux raisons :
 *  1. **Découverte** : un développeur cherchant "comment on upload une
 *     pièce d'identité" trouve cette action immédiatement, sans avoir
 *     à connaître l'API générique.
 *  2. **Garde** : impossible d'uploader une pièce d'identité avec une
 *     catégorie accidentelle (ex. `invoice`).
 *
 * La traçabilité sensible (M39-11) est gérée en aval par
 * `ViewIdentityDocumentAction`, qui impose un motif et lève
 * l'audit log.
 */
final class UploadIdentityDocumentAction extends BaseAction
{
    public function __construct(
        private readonly StoreDocumentAction $store,
    ) {}

    public function execute(UploadIdentityDocumentInput $input): Document
    {
        return $this->store->execute(
            new StoreDocumentInput(
                establishmentId: $input->establishmentId,
                categoryCode: DocumentCategoryCode::IDENTITY_DOCUMENT,
                ownerType: $input->ownerType,
                ownerId: $input->ownerId,
                title: $input->title,
                file: $input->file,
                actorId: $input->actorId,
                terminalId: $input->terminalId,
            ),
        );
    }
}
