<?php

declare(strict_types=1);

namespace App\Domain\Media\Services;

use App\Domain\Document\Services\DocumentStorageService;
use App\Domain\Media\Models\MediaAttachment;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Phase 1 — Service central des médias polymorphiques.
 *
 * Consumé par:
 *  - M2 Room photos + floor plans
 *  - M3 RoomCategory photos (migration depuis photos legacy)
 *  - M34 Product photos (à venir)
 *  - M16 Maintenance evidence (à venir)
 *  - M39 Document scans (à venir)
 *  - Tout futur module ayant besoin d'attacher une image
 *
 * Le service ne connaît pas le `subject_type` ni le `kind` — il
 * les passe à travers. C'est le client qui décide quelle paire
 * `(subject_type, kind)` utiliser. Cette séparation est ce qui rend
 * l'abstraction réellement réutilisable.
 *
 * Stockage : délègue à DocumentStorageService (M39) — pas de duplication
 * de la machinerie S3, checksum, signed URL.
 */
final class MediaAttachmentService
{
    public function __construct(
        private readonly DocumentStorageService $storage,
    ) {}

    /**
     * Dépose un média. Le checksum SHA-256 est calculé, le blob écrit
     * sur S3, la ligne créée. Pas d'idempotence — deux appels
     * successifs produisent deux attachements distincts.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function attach(
        string $subjectType,
        string $subjectId,
        string $kind,
        UploadedFile $file,
        string $actorId,
        ?string $caption = null,
        bool $isPrimary = false,
        array $metadata = [],
    ): MediaAttachment {
        $establishmentId = $this->resolveEstablishmentId($actorId);

        // Calcul checksum AVANT upload S3 (cohérence avec M39).
        $checksum = hash_file('sha256', $file->getRealPath());
        $size = (int) $file->getSize() ?: filesize($file->getRealPath());
        $mime = $file->getMimeType() ?? 'application/octet-stream';

        // Dimensions si image
        [$width, $height] = $this->detectDimensions($file, $mime);

        // Génération storage_key polymorphique
        $id = (string) Str::uuid();
        $ext = $file->getClientOriginalExtension() ?: $this->extensionFromMime($mime);
        $storageKey = sprintf(
            'media/%s/%s/%s/%s/%s.%s',
            $establishmentId,
            $this->safeSubjectType($subjectType),
            $subjectId,
            $kind,
            $id,
            $ext,
        );

        // Upload S3
        $this->storage->disk()->put($storageKey, file_get_contents($file->getRealPath()), [
            'ContentType' => $mime,
            'Metadata' => [
                'establishment-id' => $establishmentId,
                'subject-type' => $this->safeSubjectType($subjectType),
                'subject-id' => $subjectId,
                'kind' => $kind,
                'uploaded-by' => $actorId,
                'uploaded-at' => now()->toIso8601String(),
                'checksum' => $checksum,
            ],
        ]);

        // Si primary, désactiver l'éventuel primary existant pour ce couple (subject_type, subject_id, kind)
        if ($isPrimary) {
            DB::table('media_attachments')
                ->where('subject_type', $subjectType)
                ->where('subject_id', $subjectId)
                ->where('kind', $kind)
                ->where('is_primary', true)
                ->whereNull('deleted_at')
                ->update(['is_primary' => false]);
        }

        return MediaAttachment::create([
            'id' => $id,
            'establishment_id' => $establishmentId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'kind' => $kind,
            'storage_key' => $storageKey,
            'checksum_sha256' => $checksum,
            'mime_type' => $mime,
            'size_bytes' => $size,
            'width' => $width,
            'height' => $height,
            'caption' => $caption,
            'display_order' => $this->nextDisplayOrder($subjectType, $subjectId, $kind),
            'is_primary' => $isPrimary,
            'metadata' => $metadata,
            'created_by' => $actorId,
            'created_at' => now(),
        ]);
    }

    /**
     * Liste les attachements d'un subject. Filtre par kind si fourni.
     * Exclut les supprimés (deleted_at) et les remplacés (superseded_at)
     * par défaut — l'API peut forcer l'inclusion via `include_dead=true`.
     *
     * @return Collection<int, MediaAttachment>
     */
    public function forSubject(
        string $subjectType,
        string $subjectId,
        ?string $kind = null,
        bool $includeDead = false,
    ): Collection {
        $q = MediaAttachment::query()
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->orderBy('display_order')
            ->orderByDesc('created_at');

        if (! $includeDead) {
            $q->whereNull('deleted_at')
                ->whereNull('superseded_at');
        }

        if ($kind !== null) {
            $q->where('kind', $kind);
        }

        return $q->get();
    }

    /**
     * Retourne le média primary pour un couple (subject_type, subject_id, kind),
     * ou null s'il n'y en a pas.
     */
    public function primary(string $subjectType, string $subjectId, string $kind): ?MediaAttachment
    {
        return MediaAttachment::query()
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->where('kind', $kind)
            ->where('is_primary', true)
            ->whereNull('deleted_at')
            ->whereNull('superseded_at')
            ->first();
    }

    /**
     * Réordonne les attachements d'un couple (subject_type, subject_id, kind).
     * L'ordre fourni devient l'ordre `display_order` 0..N-1.
     *
     * @param  list<string>  $ids
     */
    public function reorder(
        string $subjectType,
        string $subjectId,
        string $kind,
        array $ids,
        string $actorId,
    ): void {
        DB::transaction(function () use ($subjectType, $subjectId, $kind, $ids): void {
            foreach ($ids as $order => $id) {
                DB::table('media_attachments')
                    ->where('id', $id)
                    ->where('subject_type', $subjectType)
                    ->where('subject_id', $subjectId)
                    ->where('kind', $kind)
                    ->update(['display_order' => $order]);
            }
        });
    }

    /**
     * Marque un attachement comme supprimé (soft delete). L'audit log
     * est conservé (ObservesAuditable). La ligne reste requêtable
     * pour traçabilité + purge éventuelle.
     */
    public function delete(string $id, string $actorId): MediaAttachment
    {
        $media = MediaAttachment::query()->findOrFail($id);
        $media->deleted_at = now();
        $media->deleted_by = $actorId;
        $media->save();

        Log::info('media.attachment.deleted', [
            'media_id' => $id,
            'subject_type' => $media->subject_type,
            'subject_id' => $media->subject_id,
            'kind' => $media->kind,
            'actor_id' => $actorId,
        ]);

        return $media;
    }

    /**
     * Marque un attachement comme superseded (remplacé). Une nouvelle
     * version existe ailleurs ; l'ancienne reste pour l'audit.
     */
    public function supersede(string $id): MediaAttachment
    {
        $media = MediaAttachment::query()->findOrFail($id);
        $media->superseded_at = now();
        $media->save();

        return $media;
    }

    /**
     * RGPD — anonymise un attachement. Le blob S3 est remplacé par
     * un sentinel `[REDACTED]`, le checksum recalculé, la trace
     * d'anonymisation posée. Le média reste consultable pour l'audit
     * mais perd toute valeur de présentation.
     */
    public function anonymise(string $id, string $actorId): MediaAttachment
    {
        $media = MediaAttachment::query()->findOrFail($id);

        $sentinel = '[REDACTED — media anonymised on '
            .now()->toDateString()
            .' per RGPD request]';
        $this->storage->disk()->put($media->storage_key, $sentinel, [
            'ContentType' => 'text/plain',
            'Metadata' => [
                'anonymised-at' => now()->toIso8601String(),
                'anonymised-by' => $actorId,
            ],
        ]);

        $media->mime_type = 'text/plain';
        $media->size_bytes = strlen($sentinel);
        $media->checksum_sha256 = hash('sha256', $sentinel);
        $media->width = null;
        $media->height = null;
        $media->is_primary = false;
        $media->anonymised_at = now();
        $media->anonymised_by = $actorId;
        $media->save();

        Log::warning('media.attachment.anonymised', [
            'media_id' => $id,
            'subject_type' => $media->subject_type,
            'subject_id' => $media->subject_id,
            'actor_id' => $actorId,
        ]);

        return $media;
    }

    /**
     * Résolution de l'establishment_id.
     *
     * Source de vérité : {@see TenancyContext},
     * posée au début de chaque requête par `ScopeToCurrentEstablishment`
     * (et, côté back-office, par le header `X-Establishment-Id`).
     *
     * Chantier 19 — M39-É10 (20 août 2026) : la résolution précédente
     * — « premier établissement actif de l'utilisateur, trié par
     * `joined_at` » — contournait le cloisonnement dès qu'un utilisateur
     * était rattaché à plusieurs établissements : un dépôt effectué
     * depuis le contexte B pouvait s'écrire sous le préfixe S3 et la
     * métadonnée `establishment_id` de l'établissement A. Source de la
     * fuite d'isolation sur le chemin nominal du module central
     * lui-même — donc plus grave qu'un contournement externe, car elle
     * touche l'infrastructure censée garantir l'isolation à tous les
     * modules qui l'utilisent.
     *
     * Politique d'échec : `fail-closed`. Un dépôt sans contexte
     * d'établissement lève une exception — il n'y a plus de fallback
     * "premier actif" qui masquerait silencieusement l'absence de
     * contexte. Le contrôle RBAC finira la résolution (vérification
     * que l'utilisateur a effectivement accès à cet établissement),
     * mais la résolution initiale du contexte est désormais non
     * négociable : c'est la requête qui le porte, pas l'utilisateur.
     *
     * Le paramètre `$actorId` est conservé pour la traçabilité (cf.
     * colonne `created_by` de `media_attachments`) et pour permettre
     * un futur croisement explicite « l'acteur a-t-il le droit
     * d'écrire dans l'établissement du contexte ? » — mais il n'est
     * plus utilisé pour dériver l'établissement.
     */
    private function resolveEstablishmentId(string $actorId): string
    {
        /** @var TenancyContext $context */
        $context = app(TenancyContext::class);
        $establishmentId = $context->currentEstablishmentId();

        if (! is_string($establishmentId) || $establishmentId === '') {
            throw new \RuntimeException(
                'MediaAttachment: aucun établissement dans le contexte de la requête. '
                .'ScopeToCurrentEstablishment doit tourner avant tout dépôt.'
            );
        }

        return $establishmentId;
    }

    private function nextDisplayOrder(string $subjectType, string $subjectId, string $kind): int
    {
        $current = (int) DB::table('media_attachments')
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->where('kind', $kind)
            ->whereNull('deleted_at')
            ->whereNull('superseded_at')
            ->max('display_order');

        return $current + 1;
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function detectDimensions(UploadedFile $file, string $mime): array
    {
        if (! str_starts_with($mime, 'image/')) {
            return [null, null];
        }
        try {
            $info = @getimagesize($file->getRealPath());
            if ($info === false) {
                return [null, null];
            }

            return [$info[0], $info[1]];
        } catch (\Throwable) {
            return [null, null];
        }
    }

    private function extensionFromMime(string $mime): string
    {
        return match (true) {
            str_contains($mime, 'jpeg'), str_contains($mime, 'jpg') => 'jpg',
            str_contains($mime, 'png') => 'png',
            str_contains($mime, 'webp') => 'webp',
            str_contains($mime, 'pdf') => 'pdf',
            str_contains($mime, 'svg') => 'svg',
            default => 'bin',
        };
    }

    /**
     * Transforme le FQCN en slug S3-safe (Règles S3 : pas de `/`, pas de `\\`).
     * `App\Domain\Room\Models\Room` → `App-Domain-Room-Models-Room`.
     */
    private function safeSubjectType(string $fqcn): string
    {
        return str_replace('\\', '-', $fqcn);
    }

    /**
     * URL S3 stable, sans signature (ADR-0051 §3.4). Le contrôle
     * d'accès est exercé à l'API, pas à l'URL.
     */
    public function storageUrl(MediaAttachment $media): string
    {
        return $this->storage->url($media);
    }
}
