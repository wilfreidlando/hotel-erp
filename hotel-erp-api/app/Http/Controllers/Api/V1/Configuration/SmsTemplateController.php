<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Domain\Configuration\Actions\DeleteSmsTemplateAction;
use App\Domain\Configuration\Models\SmsTemplate;
use App\Http\Resources\Configuration\SmsTemplateResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @less-than-30-lines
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

    public function show(string $id): JsonResponse
    {
        return (new SmsTemplateResource(SmsTemplate::findOrFail($id)))->response();
    }

    public function destroy(Request $request, string $id, DeleteSmsTemplateAction $action): JsonResponse
    {
        $template = SmsTemplate::findOrFail($id);
        Gate::authorize('deleteSmsTemplate', $template);

        $action->execute($template);

        return response()->json(null, 204);
    }
}
