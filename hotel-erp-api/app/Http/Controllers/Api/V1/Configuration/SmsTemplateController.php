<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\CreateSmsTemplateAction;
use App\Domain\Configuration\Actions\DeleteSmsTemplateAction;
use App\Domain\Configuration\Actions\Inputs\CreateSmsTemplateInput;
use App\Domain\Configuration\Actions\Inputs\UpdateSmsTemplateInput;
use App\Domain\Configuration\Actions\UpdateSmsTemplateAction;
use App\Domain\Configuration\Models\SmsTemplate;
use App\Http\Resources\Configuration\SmsTemplateResource;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * HOTFIX-CHECKLIST Sprint HF1ter CONF-T8:
 *   Adds store() and update() — previously the controller only exposed
 *   index/show/destroy, making it impossible to author an SMS template
 *   via the API.
 */
final class SmsTemplateController extends ConfigurationController
{
    public function index(Request $request): JsonResponse
    {
        $query = SmsTemplate::query()
            ->when($request->query('trigger'), fn ($q, $t) => $q->where('trigger', $t))
            ->when($request->query('language'), fn ($q, $l) => $q->where('language', $l))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        return SmsTemplateResource::collection($query->cursorPaginate(50))->response();
    }

    public function store(
        Request $request,
        CreateSmsTemplateAction $action,
        TenancyContext $tenancy,
    ): JsonResponse {
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            abort(403, 'No establishment bound to the current request.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'trigger' => ['required', 'string', 'max:64'],
            'content' => ['required', 'string', 'max:' . SmsTemplate::MAX_LENGTH * 4],
            'language' => ['nullable', 'string', 'size:5'],
            'variables' => ['nullable', 'array'],
            'conditions' => ['nullable', 'array'],
            'is_default' => ['nullable', 'boolean'],
            'settings' => ['nullable', 'array'],
        ]);

        $data['establishment_id'] = $establishmentId;
        $data['actor_id'] = (string) ($request->user()?->getAuthIdentifier() ?? '');

        $template = $action->execute(CreateSmsTemplateInput::fromArray($data));

        return (new SmsTemplateResource($template))->response()->setStatusCode(201);
    }

    public function show(string $id): JsonResponse
    {
        return (new SmsTemplateResource(SmsTemplate::findOrFail($id)))->response();
    }

    public function update(
        Request $request,
        string $id,
        UpdateSmsTemplateAction $action,
    ): JsonResponse {
        $template = SmsTemplate::findOrFail($id);
        Gate::authorize('updateSmsTemplate', $template);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:128'],
            'trigger' => ['nullable', 'string', 'max:64'],
            'content' => ['nullable', 'string', 'max:' . SmsTemplate::MAX_LENGTH * 4],
            'language' => ['nullable', 'string', 'size:5'],
            'status' => ['nullable', 'in:' . SmsTemplate::STATUS_DRAFT . ',' . SmsTemplate::STATUS_ACTIVE . ',' . SmsTemplate::STATUS_ARCHIVED],
            'variables' => ['nullable', 'array'],
            'conditions' => ['nullable', 'array'],
            'is_default' => ['nullable', 'boolean'],
            'settings' => ['nullable', 'array'],
        ]);
        $data['actor_id'] = (string) ($request->user()?->getAuthIdentifier() ?? '');

        $updated = $action->execute($template, UpdateSmsTemplateInput::fromArray($data));

        return (new SmsTemplateResource($updated))->response();
    }

    public function destroy(Request $request, string $id, DeleteSmsTemplateAction $action): JsonResponse
    {
        $template = SmsTemplate::findOrFail($id);
        Gate::authorize('deleteSmsTemplate', $template);

        $action->execute($template);

        return response()->json(null, 204);
    }
}
