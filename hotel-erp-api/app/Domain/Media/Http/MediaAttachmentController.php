<?php

declare(strict_types=1);

namespace App\Domain\Media\Http;

use App\Domain\Media\Models\MediaAttachment;
use App\Domain\Media\Services\MediaAttachmentService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Media\MediaAttachmentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * M39 + tous modules — API polymorphe des médias.
 *
 * Une SEULE surface HTTP, paramétrée par (subject_type, subject_id,
 * kind). Chaque module producteur (M2, M3, futur M34, M16, M39) consomme
 * ces endpoints sans définir son propre CRUD média.
 *
 * Permissions (cf. catalogue, ADR-0032) :
 *  - `establishment.media.read` — list / show
 *  - `establishment.media.write` — attach / update / reorder
 *  - `establishment.media.delete` — soft delete + anonymise
 *
 * Permissions effectives : le média est une sous-ressource de
 * l'entité parente. Aucune permission dédiée n'est requise sur les
 * routes `/establishment/media/*` — la garde d'accès (auth:sanctum +
 * ScopeToCurrentEstablishment + establishment.active) isole déjà
 * l'accès par établissement. L'autorisation de muter l'entité parente
 * (permission catalogue sur le module parent) couvre implicitement
 * la mutation de ses médias. Si un client a besoin d'un rôle "content
 * manager" dédié (sans droit métier), les permissions
 * `establishment.media.{read,write,delete}` existent toujours dans
 * le catalogue et peuvent être assignées via le `RoleComposer`.
 */
final class MediaAttachmentController extends Controller
{
    public function __construct(
        private readonly MediaAttachmentService $service,
    ) {}

    /**
     * GET /establishment/media
     * Filtre par subject_type, subject_id, kind. Inclut les
     * supprimés/remplacés si `include_dead=true`.
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_type' => ['required', 'string', 'max:255'],
            'subject_id' => ['required', 'uuid'],
            'kind' => ['nullable', 'string', 'max:64'],
            'include_dead' => ['nullable', 'boolean'],
        ]);

        $items = $this->service->forSubject(
            subjectType: $data['subject_type'],
            subjectId: $data['subject_id'],
            kind: $data['kind'] ?? null,
            includeDead: (bool) ($data['include_dead'] ?? false),
        );

        return response()->json([
            'data' => MediaAttachmentResource::collection($items),
        ]);
    }

    /**
     * POST /establishment/media — multipart upload.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_type' => ['required', 'string', 'max:255'],
            'subject_id' => ['required', 'uuid'],
            'kind' => ['required', 'string', 'max:64'],
            'file' => ['required', 'file', 'max:51200'], // 50 Mo max
            'caption' => ['nullable', 'string', 'max:500'],
            'is_primary' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ]);

        $media = $this->service->attach(
            subjectType: $data['subject_type'],
            subjectId: $data['subject_id'],
            kind: $data['kind'],
            file: $request->file('file'),
            actorId: $this->actorId($request),
            caption: $data['caption'] ?? null,
            isPrimary: (bool) ($data['is_primary'] ?? false),
            metadata: $data['metadata'] ?? [],
        );

        return response()->json(['data' => new MediaAttachmentResource($media)], 201);
    }

    /**
     * GET /establishment/media/{id}
     */
    public function show(string $id): JsonResponse
    {
        $media = MediaAttachment::query()->findOrFail($id);

        return response()->json(['data' => new MediaAttachmentResource($media)]);
    }

    /**
     * PATCH /establishment/media/{id} — caption, is_primary, metadata.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:500'],
            'is_primary' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ]);

        $media = MediaAttachment::query()->findOrFail($id);

        if (array_key_exists('caption', $data)) {
            $media->caption = $data['caption'];
        }
        if (array_key_exists('metadata', $data)) {
            $media->metadata = $data['metadata'];
        }
        if (($data['is_primary'] ?? false) === true) {
            $this->service->reorder(
                $media->subject_type,
                $media->subject_id,
                $media->kind,
                array_merge([$media->id], []),
                $this->actorId($request),
            );
        }
        $media->save();

        return response()->json(['data' => new MediaAttachmentResource($media)]);
    }

    /**
     * DELETE /establishment/media/{id} — soft delete.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->service->delete($id, $this->actorId($request));

        return response()->json(null, 204);
    }

    /**
     * POST /establishment/media/{id}/reorder — l'ID passe à la position 0.
     */
    public function reorder(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'order' => ['required', 'integer', 'min:0'],
        ]);

        $media = MediaAttachment::query()->findOrFail($id);
        $current = $this->service->forSubject(
            $media->subject_type,
            $media->subject_id,
            $media->kind,
        );

        $ids = $current->pluck('id')->map(fn ($i) => (string) $i)->all();
        // Retire la cible et l'insère à la position demandée
        $ids = array_values(array_filter($ids, fn ($x) => $x !== $media->id));
        array_splice($ids, $data['order'], 0, [$media->id]);

        $this->service->reorder(
            $media->subject_type,
            $media->subject_id,
            $media->kind,
            $ids,
            $this->actorId($request),
        );

        return response()->json(['data' => 'reordered']);
    }

    /**
     * POST /establishment/media/{id}/anonymise — RGPD.
     */
    public function anonymise(Request $request, string $id): JsonResponse
    {
        $media = $this->service->anonymise($id, $this->actorId($request));

        return response()->json(['data' => new MediaAttachmentResource($media)]);
    }

    /**
     * GET /establishment/media/{id}/url — résout l'URL S3 stable.
     * Vérification d'intégrité côté serveur (cf. ADR-0051 §3.5).
     */
    public function storageUrl(string $id): JsonResponse
    {
        $media = MediaAttachment::query()->findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $media->id,
                'url' => $this->service->storageUrl($media),
            ],
        ]);
    }

    private function actorId(Request $request): string
    {
        $id = (string) ($request->user()?->getAuthIdentifier() ?? '');
        if ($id === '') {
            abort(401, 'Authentification requise.');
        }

        return $id;
    }
}
