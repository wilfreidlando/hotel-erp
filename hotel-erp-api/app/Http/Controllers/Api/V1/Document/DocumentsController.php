<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Document;

use App\Domain\Document\Actions\AnonymiseDocumentAction;
use App\Domain\Document\Actions\AnonymiseDocumentInput;
use App\Domain\Document\Actions\AppendDocumentVersionAction;
use App\Domain\Document\Actions\AppendDocumentVersionInput;
use App\Domain\Document\Actions\RetrieveDocumentAction;
use App\Domain\Document\Actions\RetrieveDocumentActionType;
use App\Domain\Document\Actions\RetrieveDocumentInput;
use App\Domain\Document\Actions\StoreDocumentAction;
use App\Domain\Document\Actions\StoreDocumentInput;
use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Enums\OwnerEntityType;
use App\Domain\Document\Models\Document;
use App\Domain\Document\Services\StorageQuotaService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * M39 — API de gestion des documents importés.
 *
 * Endpoints principaux :
 *  - POST /establishment/documents — dépose un document
 *  - GET  /establishment/documents/{id} — récupère l'URL stable + métadonnées
 *  - POST /establishment/documents/{id}/versions — nouvelle version
 *  - POST /establishment/documents/{id}/anonymise — anonymisation RGPD
 *  - GET  /establishment/documents/quota — quota de l'établissement
 *
 * Les permissions (RBAC, ADR-0032) sont vérifiées via le middleware
 * `require.permission` (alias de `PermissionMiddleware`) déclaré sur
 * chaque route. Pas de vérification applicative redondante ici.
 */
final class DocumentsController extends Controller
{
    public function __construct(
        private readonly StoreDocumentAction $store,
        private readonly AppendDocumentVersionAction $append,
        private readonly RetrieveDocumentAction $retrieve,
        private readonly AnonymiseDocumentAction $anonymise,
        private readonly StorageQuotaService $quota,
    ) {}

    /**
     * Chantier 6 (23 août 2026) — aucun endpoint ne permettait de
     * **retrouver** les documents d'un propriétaire donné : `store()`
     * dépose, `show()` consulte un document déjà connu par son id,
     * mais rien ne répondait à « quelles pièces existent pour ce
     * client ? ». Les deux composants front déjà écrits pour l'upload
     * et la consultation (`IdentityDocumentUpload`/`IdentityDocumentViewer`,
     * Lot 3) n'avaient donc aucun moyen d'être atteints depuis un écran
     * réel — orphelins depuis leur écriture.
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'owner_type' => ['required', 'string', Rule::in(array_column(OwnerEntityType::cases(), 'value'))],
            'owner_id' => ['required', 'uuid'],
        ]);

        $documents = Document::query()
            ->where('owner_type', $data['owner_type'])
            ->where('owner_id', $data['owner_id'])
            ->where('is_anonymised', false)
            ->with('category', 'currentVersion')
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $documents]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_code' => ['required', 'string', Rule::in(array_column(DocumentCategoryCode::cases(), 'value'))],
            'owner_type' => ['required', 'string', Rule::in(array_column(OwnerEntityType::cases(), 'value'))],
            'owner_id' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:10240'], // 10 Mo max
        ]);

        $terminalId = $request->headers->get('X-Terminal-Id') ?: null;

        $document = $this->store->execute(
            new StoreDocumentInput(
                establishmentId: (string) $request->user()?->getAuthIdentifier() === null
                    ? $this->resolveEstablishmentId($request)
                    : $this->resolveEstablishmentId($request),
                categoryCode: DocumentCategoryCode::from($data['category_code']),
                ownerType: OwnerEntityType::from($data['owner_type']),
                ownerId: $data['owner_id'],
                title: $data['title'],
                file: $data['file'],
                actorId: (string) $request->user()?->getAuthIdentifier(),
                terminalId: $terminalId,
            ),
        );

        return response()->json(['data' => $document], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'version_id' => ['nullable', 'uuid'],
            'action' => ['nullable', Rule::in(['view', 'download'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $document = Document::query()->findOrFail($id);
        $versionId = $data['version_id'] ?? $document->current_version_id;
        if ($versionId === null) {
            return response()->json(['error' => 'Document has no current version.'], 422);
        }

        $result = $this->retrieve->execute(
            new RetrieveDocumentInput(
                documentId: $id,
                versionId: $versionId,
                actorId: (string) $request->user()?->getAuthIdentifier(),
                action: ($data['action'] ?? 'view') === 'download'
                    ? RetrieveDocumentActionType::DOWNLOAD
                    : RetrieveDocumentActionType::VIEW,
                reason: $data['reason'] ?? null,
                terminalId: $request->headers->get('X-Terminal-Id') ?: null,
            ),
        );

        return response()->json([
            'data' => [
                'url' => $result->url,
                'document' => $result->document,
                'version' => $result->version,
            ],
        ]);
    }

    public function appendVersion(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $version = $this->append->execute(
            new AppendDocumentVersionInput(
                documentId: $id,
                file: $data['file'],
                actorId: (string) $request->user()?->getAuthIdentifier(),
                reason: $data['reason'],
                terminalId: $request->headers->get('X-Terminal-Id') ?: null,
            ),
        );

        return response()->json(['data' => $version], 201);
    }

    public function anonymise(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $document = $this->anonymise->execute(
            new AnonymiseDocumentInput(
                documentId: $id,
                actorId: (string) $request->user()?->getAuthIdentifier(),
                reason: $data['reason'],
                terminalId: $request->headers->get('X-Terminal-Id') ?: null,
            ),
        );

        return response()->json(['data' => $document]);
    }

    public function quota(Request $request): JsonResponse
    {
        $establishmentId = $this->resolveEstablishmentId($request);
        $quota = $this->quota->for($establishmentId);

        return response()->json(['data' => $quota]);
    }

    private function resolveEstablishmentId(Request $request): string
    {
        $establishment = $request->attributes->get('current_establishment_id');
        if (is_string($establishment) && $establishment !== '') {
            return $establishment;
        }

        // Fallback : un établissement passé en paramètre (cas M14
        // cross-établissement pour le directeur de groupe).
        $candidate = $request->query('establishment_id') ?? $request->input('establishment_id');
        if (is_string($candidate) && $candidate !== '') {
            return $candidate;
        }

        abort(400, 'establishment_id requis.');
    }
}