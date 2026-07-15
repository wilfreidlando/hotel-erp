<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateDocumentTemplateAction;
use App\Domain\Configuration\Actions\DeleteDocumentTemplateAction;
use App\Domain\Configuration\Actions\Inputs\CreateDocumentTemplateInput;
use App\Domain\Configuration\Actions\UpdateDocumentTemplateAction;
use App\Domain\Configuration\Actions\Inputs\UpdateDocumentTemplateInput;
use App\Domain\Configuration\Models\DocumentTemplate;
use App\Http\Resources\Configuration\DocumentTemplateResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @less-than-30-lines
 */
final class DocumentTemplateController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = DocumentTemplate::query()
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('language'), fn ($q, $l) => $q->where('language', $l))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        return DocumentTemplateResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new DocumentTemplateResource(DocumentTemplate::findOrFail($id)))->response();
    }

    public function store(Request $request, CreateDocumentTemplateAction $action): JsonResponse
    {
        Gate::authorize('createDocumentTemplate', [DocumentTemplate::class, $request->header('X-Establishment-Id')]);

        $input = CreateDocumentTemplateInput::from($request->merge([
            'establishment_id' => $request->header('X-Establishment-Id'),
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new DocumentTemplateResource($action->execute($input)))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id, UpdateDocumentTemplateAction $action): JsonResponse
    {
        $template = DocumentTemplate::findOrFail($id);
        Gate::authorize('updateDocumentTemplate', $template);

        $input = UpdateDocumentTemplateInput::from($request->merge([
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new DocumentTemplateResource($action->execute($template, $input)))->response();
    }

    public function destroy(Request $request, string $id, DeleteDocumentTemplateAction $action): JsonResponse
    {
        $template = DocumentTemplate::findOrFail($id);
        Gate::authorize('deleteDocumentTemplate', $template);

        $action->execute($template);

        return response()->json(null, 204);
    }
}
