<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateEmailTemplateAction;
use App\Domain\Configuration\Actions\DeleteEmailTemplateAction;
use App\Domain\Configuration\Actions\Inputs\CreateEmailTemplateInput;
use App\Domain\Configuration\Actions\UpdateEmailTemplateAction;
use App\Domain\Configuration\Actions\Inputs\UpdateEmailTemplateInput;
use App\Domain\Configuration\Models\EmailTemplate;
use App\Http\Resources\Configuration\EmailTemplateResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @less-than-30-lines
 */
final class EmailTemplateController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = EmailTemplate::query()
            ->when($request->query('trigger'), fn ($q, $t) => $q->where('trigger', $t))
            ->when($request->query('language'), fn ($q, $l) => $q->where('language', $l))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        return EmailTemplateResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(string $id): JsonResponse
    {
        return (new EmailTemplateResource(EmailTemplate::findOrFail($id)))->response();
    }

    public function store(Request $request, CreateEmailTemplateAction $action): JsonResponse
    {
        Gate::authorize('createEmailTemplate', [EmailTemplate::class, $request->header('X-Establishment-Id')]);

        $input = CreateEmailTemplateInput::from($request->merge([
            'establishment_id' => $request->header('X-Establishment-Id'),
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new EmailTemplateResource($action->execute($input)))->response()->setStatusCode(201);
    }

    public function update(Request $request, string $id, UpdateEmailTemplateAction $action): JsonResponse
    {
        $template = EmailTemplate::findOrFail($id);
        Gate::authorize('updateEmailTemplate', $template);

        $input = UpdateEmailTemplateInput::from($request->merge([
            'actor_id' => (string) $request->user()->getKey(),
        ])->all());

        return (new EmailTemplateResource($action->execute($template, $input)))->response();
    }

    public function destroy(Request $request, string $id, DeleteEmailTemplateAction $action): JsonResponse
    {
        $template = EmailTemplate::findOrFail($id);
        Gate::authorize('deleteEmailTemplate', $template);

        $action->execute($template);

        return response()->json(null, 204);
    }
}
