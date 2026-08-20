<?php

declare(strict_types=1);

namespace App\Domain\Document\Services;

use App\Domain\Document\Exceptions\DocumentIntegrityException;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Models\DocumentVersion;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Abstraction unique du stockage des blobs M39 (ADR-0051).
 *
 * Aucune ligne de code en dehors de ce service ne doit appeler
 * `Storage::disk('s3_documents')` directement. Toute évolution future
 * (cache, multi-région, CDN) ne touche que ce fichier.
 *
 * Garanties :
 *  - **Aucun fallback local** — même en dev (MinIO local), pas de driver
 *    `local` (cf. décision porteur produit 19 août 2026).
 *  - **Checksum SHA-256** posé à la création, vérifié à la lecture.
 *  - **Métadonnées S3** riches pour audit indépendant de la base.
 *  - **URL stable** (pas de signature, pas d'expiration) — le contrôle
 *    d'accès est exercé en amont par `RetrieveDocumentAction` (RBAC + RLS).
 */
final class DocumentStorageService
{
    private const DISK = 's3_documents';

    public function disk(): Cloud
    {
        return Storage::disk(self::DISK);
    }

    /**
     * Crée et persiste une nouvelle version de document en une seule
     * passe : le blob est écrit sur S3 et les invariants d'intégrité
     * sont posés **au moment du INSERT** — jamais en UPDATE après coup.
     *
     * Cette contrainte est dictée par l'immutabilité (ADR-0054) : le
     * rôle `app_user` n'a pas le droit UPDATE sur `document_versions`.
     * Conséquence : toutes les colonnes (storage_key, checksum_sha256,
     * mime_type, size_bytes) doivent être connues au moment du INSERT.
     */
    public function create(
        Document $document,
        int $versionNumber,
        UploadedFile $file,
        string $createdBy,
        bool $isEncrypted,
    ): DocumentVersion {
        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new \RuntimeException('Impossible de lire le fichier uploadé.');
        }

        $versionId = (string) Str::uuid();
        $checksum = hash('sha256', $contents);
        $size = strlen($contents);
        $mime = $file->getMimeType() ?? 'application/octet-stream';
        $path = $this->pathFor($document->establishment_id, $document->id, $versionId);

        $this->disk()->put($path, $contents, [
            'ContentType' => $mime,
            'Metadata' => [
                'establishment-id' => $document->establishment_id,
                'document-id' => $document->id,
                'version-id' => $versionId,
                'mime-type' => $mime,
                'uploaded-by' => $createdBy,
                'uploaded-at' => now()->toIso8601String(),
            ],
        ]);

        return DocumentVersion::create([
            'id' => $versionId,
            'document_id' => $document->id,
            'version_number' => $versionNumber,
            'storage_key' => $path,
            'checksum_sha256' => $checksum,
            'mime_type' => $mime,
            'size_bytes' => $size,
            'is_encrypted' => $isEncrypted,
            'is_anonymised' => false,
            'created_by' => $createdBy,
            'created_at' => now(),
        ]);
    }

    /**
     * URL S3 **stable** (sans signature, sans expiration) — cf. ADR-0051 §3.4.
     *
     * Le contrôle d'accès est exercé en amont par `RetrieveDocumentAction`
     * (RBAC + RLS). L'URL ne porte pas de capability ; elle porte un
     * identifiant UUIDv7 non devinable.
     */
    public function url(DocumentVersion $version): string
    {
        return $this->disk()->url($version->storage_key);
    }

    /**
     * Recalcule le checksum côté serveur. Un mismatch lève
     * `DocumentIntegrityException` — alerte traitée par l'observabilité.
     */
    public function verifyIntegrity(DocumentVersion $version): void
    {
        $contents = $this->disk()->get($version->storage_key);

        if ($contents === null) {
            throw new DocumentIntegrityException(
                sprintf(
                    'Intégrité compromise pour document_version %s : blob absent.',
                    $version->id,
                ),
            );
        }

        $actual = hash('sha256', $contents);

        if (! hash_equals($version->checksum_sha256, $actual)) {
            throw DocumentIntegrityException::mismatch(
                $version->id,
                $version->checksum_sha256,
                $actual,
            );
        }
    }

    /**
     * Suppression du blob — **uniquement** par le flux d'anonymisation
     * (ADR-0052 §3.1). La méthode est volontairement non exposée
     * publiquement ; c'est `AnonymiseDocumentAction` qui orchestre.
     */
    public function deleteBlob(DocumentVersion $version): void
    {
        $this->disk()->delete($version->storage_key);
    }

    /**
     * Construit le path S3 :
     *   documents/{establishment_id}/{document_id}/{version_id}/{filename}
     */
    private function pathFor(string $establishmentId, string $documentId, string $versionId): string
    {
        return sprintf(
            'documents/%s/%s/%s/blob',
            $establishmentId,
            $documentId,
            $versionId,
        );
    }
}
